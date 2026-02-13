<?php
/**
 * Edit Page with Section Management - Dynamic Form Fields
 * 
 * Extended with:
 * - Module 1: Drag & Drop Section Manager
 * - Module 2: Page-Level Permissions
 * - Module 3: Template System
 */

require_once __DIR__ . '/includes/header.php';
require_once __DIR__ . '/../includes/module_helpers.php';

// Get page ID
$pageId = isset($_GET['id']) ? (int)$_GET['id'] : 0;
if (!$pageId) {
    setFlash('danger', 'Invalid page ID');
    redirect('pages.php');
}

// Get page data
$page = getPageById($pageId);
if (!$page) {
    setFlash('danger', 'Page not found');
    redirect('pages.php');
}

// Check view permission
if (!canViewPage($pageId)) {
    setFlash('danger', 'You do not have permission to view this page');
    redirect('pages.php');
}

// Check edit permission
$canEdit = canEditPage($pageId);

$pageTitle = 'Edit: ' . escape($page['title']);

// Handle page update
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_page']) && $canEdit) {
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
            if (empty($slug)) {
                $slug = generateSlug($title);
            } else {
                $slug = generateSlug($slug);
            }

            $db = getDb();
            $stmt = $db->prepare("SELECT id FROM pages WHERE slug = ? AND id != ? AND deleted_at IS NULL");
            $stmt->execute([$slug, $pageId]);
            if ($stmt->fetch()) {
                setFlash('danger', 'A page with this slug already exists.');
            } else {
                if (updatePage($pageId, [
                    'title' => $title,
                    'slug' => $slug,
                    'meta_title' => $metaTitle,
                    'meta_description' => $metaDescription,
                    'content' => $content,
                    'status' => $status
                ])) {
                    // Log the action
                    logAction($_SESSION['admin_id'] ?? null, 'page_edit', 'page', $pageId, [
                        'title' => $title
                    ]);
                    
                    $page = getPageById($pageId);
                    setFlash('success', 'Page updated successfully');
                } else {
                    setFlash('danger', 'Failed to update page');
                }
            }
        }
    }
    redirect('page-edit.php?id=' . $pageId);
}

// Handle section operations
if ($_SERVER['REQUEST_METHOD'] === 'POST' && $canEdit) {
    if (isset($_POST['add_section'])) {
        if (!validateCsrfToken($_POST['csrf_token'] ?? '')) {
            setFlash('danger', 'Invalid CSRF token');
        } else {
            $sectionType = sanitize($_POST['section_type'] ?? '');
            if (empty($sectionType)) {
                setFlash('danger', 'Section type is required');
            } else {
                $position = getNextSectionPosition($pageId);
                if (createSection([
                    'page_id' => $pageId,
                    'section_type' => $sectionType,
                    'section_order' => $position,
                    'title' => sanitize($_POST['section_title'] ?? ''),
                    'content' => $_POST['section_content'] ?? '',
                    'settings' => json_encode($_POST['section_settings'] ?? [])
                ])) {
                    logAction($_SESSION['admin_id'] ?? null, 'section_create', 'section', $db->lastInsertId(), [
                        'page_id' => $pageId,
                        'type' => $sectionType
                    ]);
                    setFlash('success', 'Section added successfully');
                } else {
                    setFlash('danger', 'Failed to add section');
                }
            }
        }
        redirect('page-edit.php?id=' . $pageId);
    }

    if (isset($_POST['update_section'])) {
        if (!validateCsrfToken($_POST['csrf_token'] ?? '')) {
            setFlash('danger', 'Invalid CSRF token');
        } else {
            $sectionId = (int)($_POST['section_id'] ?? 0);
            if (updateSection($sectionId, [
                'section_type' => sanitize($_POST['section_type'] ?? ''),
                'section_order' => (int)($_POST['section_order'] ?? 0),
                'title' => sanitize($_POST['section_title'] ?? ''),
                'content' => $_POST['section_content'] ?? '',
                'settings' => json_encode($_POST['section_settings'] ?? [])
            ])) {
                logAction($_SESSION['admin_id'] ?? null, 'section_edit', 'section', $sectionId, [
                    'page_id' => $pageId
                ]);
                setFlash('success', 'Section updated successfully');
            } else {
                setFlash('danger', 'Failed to update section');
            }
        }
        redirect('page-edit.php?id=' . $pageId);
    }

    if (isset($_GET['delete_section']) && isset($_GET['csrf_token'])) {
        if (!validateCsrfToken($_GET['csrf_token'])) {
            setFlash('danger', 'Invalid CSRF token');
        } else {
            $sectionId = (int)$_GET['delete_section'];
            if (deleteSection($sectionId)) {
                logAction($_SESSION['admin_id'] ?? null, 'section_delete', 'section', $sectionId, [
                    'page_id' => $pageId
                ]);
                setFlash('success', 'Section deleted successfully');
            } else {
                setFlash('danger', 'Failed to delete section');
            }
        }
        redirect('page-edit.php?id=' . $pageId);
    }
}

$sections = getSectionsByPageId($pageId);
$csrfToken = generateCsrfToken();
?>

<div class="dashboard-container fade-in">
    <!-- Editor Header -->
    <div class="editor-header">
        <div>
            <h1 class="editor-title"><?php echo escape($page['title']); ?></h1>
            <div style="display: flex; align-items: center; gap: 12px; margin-top: 8px;">
                <span class="badge <?php echo $page['status'] === 'publish' ? 'badge-success' : 'badge-secondary'; ?>">
                    <?php echo $page['status']; ?>
                </span>
                <code style="color: var(--text-muted);">/<?php echo escape($page['slug']); ?></code>
                <?php if (!$canEdit): ?>
                    <span class="badge badge-warning">View Only</span>
                <?php endif; ?>
            </div>
        </div>
        <div class="editor-actions">
            <a href="../?page=<?php echo urlencode($page['slug']); ?>" target="_blank" class="btn btn-secondary">
                <i class="fas fa-external-link-alt"></i>
                Preview
            </a>
            <?php if ($canEdit): ?>
                <button type="button" id="save-as-template" class="btn btn-secondary">
                    <i class="fas fa-save"></i>
                    Save as Template
                </button>
            <?php endif; ?>
            <?php if (isSuperAdmin()): ?>
                <button type="button" id="open-permissions" class="btn btn-secondary">
                    <i class="fas fa-shield-alt"></i>
                    Permissions
                </button>
            <?php endif; ?>
            <a href="pages.php" class="btn btn-secondary">
                <i class="fas fa-list"></i>
                All Pages
            </a>
        </div>
    </div>

    <!-- Editor Grid -->
    <div class="editor-grid">
        <!-- Page Settings -->
        <div class="editor-card">
            <div class="card-header">
                <h2 class="card-title">Page Settings</h2>
            </div>
            <div class="card-body">
                <form method="POST" <?php echo $canEdit ? '' : 'onsubmit="return false;"'; ?>>
                    <input type="hidden" name="csrf_token" value="<?php echo $csrfToken; ?>">
                    <input type="hidden" name="update_page" value="1">
                    
                    <div class="settings-grid">
                        <div class="form-group">
                            <label for="title">Page Title *</label>
                            <input type="text" id="title" name="title" class="form-control" 
                                   value="<?php echo escape($page['title']); ?>" required <?php echo $canEdit ? '' : 'readonly'; ?>>
                        </div>
                        
                        <div class="form-group">
                            <label for="slug">URL Slug</label>
                            <input type="text" id="slug" name="slug" class="form-control" 
                                   value="<?php echo escape($page['slug']); ?>" <?php echo $canEdit ? '' : 'readonly'; ?>>
                        </div>
                    </div>
                    
                    <div class="form-row">
                        <div class="form-group">
                            <label for="meta_title">Meta Title</label>
                            <input type="text" id="meta_title" name="meta_title" class="form-control" 
                                   value="<?php echo escape($page['meta_title'] ?? ''); ?>" <?php echo $canEdit ? '' : 'readonly'; ?>>
                        </div>
                        
                        <div class="form-group">
                            <label for="status">Status</label>
                            <select id="status" name="status" class="form-control" <?php echo $canEdit ? '' : 'disabled'; ?>>
                                <option value="draft" <?php echo ($page['status'] ?? 'draft') === 'draft' ? 'selected' : ''; ?>>Draft</option>
                                <option value="publish" <?php echo ($page['status'] ?? '') === 'publish' ? 'selected' : ''; ?>>Published</option>
                            </select>
                        </div>
                    </div>
                    
                    <div class="form-group">
                        <label for="meta_description">Meta Description</label>
                        <textarea id="meta_description" name="meta_description" class="form-control" rows="2" <?php echo $canEdit ? '' : 'readonly'; ?>><?php echo escape($page['meta_description'] ?? ''); ?></textarea>
                    </div>
                    
                    <div class="form-group">
                        <label for="content">Page Content</label>
                        <textarea id="content" name="content" class="form-control tinymce-editor" rows="8" <?php echo $canEdit ? '' : 'readonly'; ?>><?php echo $page['content'] ?? ''; ?></textarea>
                    </div>
                    
                    <?php if ($canEdit): ?>
                    <button type="submit" class="btn btn-primary">
                        <i class="fas fa-save"></i>
                        Save Changes
                    </button>
                    <?php else: ?>
                    <div class="alert alert-warning">
                        <i class="fas fa-lock"></i>
                        You have view-only access to this page. Contact a manager for edit permissions.
                    </div>
                    <?php endif; ?>
                </form>
            </div>
        </div>

        <!-- Add Section (only visible if can edit) -->
        <?php if ($canEdit): ?>
        <div class="editor-card">
            <div class="card-header">
                <h2 class="card-title">Add Section</h2>
            </div>
            <div class="card-body">
                <form method="POST" id="add-section-form">
                    <input type="hidden" name="csrf_token" value="<?php echo $csrfToken; ?>">
                    <input type="hidden" name="add_section" value="1">
                    
                    <!-- Section Type Selection -->
                    <div class="form-group">
                        <label for="section_type">Section Type *</label>
                        <select id="section_type" name="section_type" class="form-control" required onchange="showSectionFields(this.value)">
                            <option value="">Select section type...</option>
                            <option value="heading">Heading</option>
                            <option value="paragraph">Paragraph</option>
                            <option value="hero">Hero Banner</option>
                            <option value="split-50-50">50/50 Split</option>
                            <option value="features">Features</option>
                            <option value="gallery">Gallery</option>
                            <option value="cta">Call to Action</option>
                            <option value="contact">Contact Form</option>
                            <option value="html">Custom HTML</option>
                        </select>
                    </div>
                    
                    <!-- Section Title -->
                    <div class="form-group">
                        <label for="section_title">Section Title</label>
                        <input type="text" id="section_title" name="section_title" class="form-control" 
                               placeholder="Optional title">
                    </div>
                    
                    <!-- Dynamic Fields Container -->
                    <div id="dynamic-fields">
                        <!-- Content Field (shown for most types) -->
                        <div class="form-group dynamic-field" data-types="paragraph,features,gallery,cta,contact,html">
                            <label for="section_content">Content</label>
                            <textarea id="section_content" name="section_content" class="form-control" rows="4" placeholder="Enter content..."></textarea>
                        </div>
                        
                        <!-- Heading Fields -->
                        <div class="dynamic-field" data-types="heading" style="display: none;">
                            <div class="form-row">
                                <div class="form-group">
                                    <label for="heading_level">Heading Level</label>
                                    <select id="heading_level" name="section_settings[heading_level]" class="form-control">
                                        <option value="h1">H1</option>
                                        <option value="h2" selected>H2</option>
                                        <option value="h3">H3</option>
                                    </select>
                                </div>
                                <div class="form-group">
                                    <label for="heading_alignment">Alignment</label>
                                    <select id="heading_alignment" name="section_settings[alignment]" class="form-control">
                                        <option value="left">Left</option>
                                        <option value="center" selected>Center</option>
                                        <option value="right">Right</option>
                                    </select>
                                </div>
                            </div>
                            <div class="form-group">
                                <label for="heading_subtitle">Subtitle</label>
                                <input type="text" id="heading_subtitle" name="section_settings[subtitle]" class="form-control" 
                                       placeholder="Optional subtitle">
                            </div>
                        </div>
                        
                        <!-- Hero Fields -->
                        <div class="dynamic-field" data-types="hero" style="display: none;">
                            <div class="form-group">
                                <label for="hero_subtitle">Subtitle</label>
                                <input type="text" id="hero_subtitle" name="section_settings[subtitle]" class="form-control" 
                                       placeholder="Optional subtitle">
                            </div>
                            <div class="form-group">
                                <label>Background Image</label>
                                <input type="hidden" id="hero_bg_image" name="section_settings[background_image]" value="">
                                <div class="image-upload-wrapper">
                                    <div class="image-preview" id="hero_bg_preview">
                                        <span style="color: var(--text-muted);">Click to upload image</span>
                                    </div>
                                    <button type="button" class="image-upload-btn" data-input="hero_bg_image" data-preview="hero_bg_preview">
                                        <i class="fas fa-upload"></i>
                                        <span>Upload Image</span>
                                    </button>
                                </div>
                            </div>
                        </div>
                        
                        <!-- 50/50 Split Fields -->
                        <div class="dynamic-field" data-types="split-50-50" style="display: none;">
                            <div class="form-group">
                                <label>Section Image</label>
                                <input type="hidden" id="split_image" name="section_settings[image_url]" value="">
                                <div class="image-upload-wrapper">
                                    <div class="image-preview" id="split_image_preview">
                                        <span style="color: var(--text-muted);">Click to upload image</span>
                                    </div>
                                    <button type="button" class="image-upload-btn" data-input="split_image" data-preview="split_image_preview">
                                        <i class="fas fa-upload"></i>
                                        <span>Upload Image</span>
                                    </button>
                                </div>
                            </div>
                            <div class="form-group">
                                <label for="split_image_position">Image Position</label>
                                <select id="split_image_position" name="section_settings[image_position]" class="form-control">
                                    <option value="left">Left</option>
                                    <option value="right">Right</option>
                                </select>
                            </div>
                            <hr style="margin: 20px 0; border: none; border-top: 1px solid var(--border-light);">
                            <h4 style="margin-bottom: 15px;">Text Content</h4>
                            <div class="form-group">
                                <label for="split_title">Heading</label>
                                <input type="text" id="split_title" name="section_title" class="form-control" 
                                       placeholder="Enter heading">
                            </div>
                            <div class="form-group">
                                <label for="split_content">Paragraph</label>
                                <textarea id="split_content" name="section_content" class="form-control" rows="4" 
                                          placeholder="Enter paragraph content"></textarea>
                            </div>
                            <h4 style="margin: 20px 0 15px 0;">Button (Optional)</h4>
                            <div class="form-row">
                                <div class="form-group">
                                    <label for="split_button_text">Button Text</label>
                                    <input type="text" id="split_button_text" name="section_settings[button_text]" class="form-control" 
                                           placeholder="e.g., Learn More">
                                </div>
                                <div class="form-group">
                                    <label for="split_button_link">Button Link</label>
                                    <input type="text" id="split_button_link" name="section_settings[button_link]" class="form-control" 
                                           placeholder="e.g., #about or https://...">
                                </div>
                            </div>
                        </div>
                        
                        <!-- Features Fields -->
                        <div class="dynamic-field" data-types="features" style="display: none;">
                            <div class="form-group">
                                <label>Features (one per line with icon class)</label>
                                <textarea id="features_content" name="section_content" class="form-control" rows="4" placeholder="Feature 1&#10;Feature 2&#10;Feature 3"></textarea>
                                <small style="color: var(--text-muted);">Enter each feature on a new line</small>
                            </div>
                        </div>
                        
                        <!-- CTA Fields -->
                        <div class="dynamic-field" data-types="cta" style="display: none;">
                            <div class="form-group">
                                <label for="cta_button_text">Button Text</label>
                                <input type="text" id="cta_button_text" name="section_settings[button_text]" class="form-control" 
                                       placeholder="e.g., Get Started">
                            </div>
                            <div class="form-group">
                                <label for="cta_button_link">Button Link</label>
                                <input type="text" id="cta_button_link" name="section_settings[button_link]" class="form-control" 
                                       placeholder="e.g., # or https://...">
                            </div>
                        </div>
                        
                        <!-- Gallery Fields -->
                        <div class="dynamic-field" data-types="gallery" style="display: none;">
                            <div class="form-group">
                                <label>Gallery Images (one URL per line)</label>
                                <textarea id="gallery_content" name="section_content" class="form-control" rows="4" 
                                          placeholder="https://example.com/image1.jpg&#10;https://example.com/image2.jpg"></textarea>
                            </div>
                        </div>
                        
                        <!-- HTML Fields -->
                        <div class="dynamic-field" data-types="html" style="display: none;">
                            <div class="form-group">
                                <label for="html_content">Custom HTML</label>
                                <textarea id="html_content" name="section_content" class="form-control" rows="6" 
                                          placeholder="<div>Your HTML code here</div>"></textarea>
                            </div>
                        </div>
                        
                        <!-- CSS Settings (for all types) -->
                        <div class="dynamic-field" data-types="all" style="display: block;">
                            <div class="form-row">
                                <div class="form-group">
                                    <label>Background Color</label>
                                    <div class="color-picker-wrapper">
                                        <input type="color" class="color-picker-input" 
                                               name="section_settings[background_color]" value="#ffffff">
                                        <input type="text" class="form-control color-hex-input" 
                                               placeholder="#ffffff" value="#ffffff">
                                    </div>
                                </div>
                                <div class="form-group">
                                    <label>Text Color</label>
                                    <div class="color-picker-wrapper">
                                        <input type="color" class="color-picker-input" 
                                               name="section_settings[text_color]" value="#333333">
                                        <input type="text" class="form-control color-hex-input" 
                                               placeholder="#333333" value="#333333">
                                    </div>
                                </div>
                            </div>
                            <div class="form-group">
                                <label>Padding</label>
                                <select name="section_settings[padding]" class="form-control">
                                    <option value="small">Small</option>
                                    <option value="medium" selected>Medium</option>
                                    <option value="large">Large</option>
                                </select>
                            </div>
                        </div>
                    </div>
                    
                    <button type="submit" class="btn btn-primary" style="width: 100%; margin-top: 16px;">
                        <i class="fas fa-plus"></i>
                        Add Section
                    </button>
                </form>
            </div>
        </div>
        <?php endif; ?>

        <!-- Sections List with Drag & Drop -->
        <div class="editor-card full-width">
            <div class="card-header">
                <h2 class="card-title">Page Sections (<?php echo count($sections); ?>)</h2>
                <?php if ($canEdit && count($sections) > 1): ?>
                <small style="color: var(--text-muted);">Drag sections to reorder</small>
                <?php endif; ?>
            </div>
            <div class="card-body" style="padding: 0;">
                <?php if (!empty($sections)): ?>
                    <div class="section-list" id="section-list">
                        <?php 
                        // Sort by position for display
                        usort($sections, function($a, $b) {
                            return ($a['position'] ?? 0) - ($b['position'] ?? 0);
                        });
                        
                        foreach ($sections as $index => $section): 
                            $sectionSettings = json_decode($section['settings'] ?? '{}', true);
                            $isVisible = $section['is_visible'] ?? 1;
                        ?>
                            <div class="section-item <?php echo $isVisible ? '' : 'section-hidden'; ?>" 
                                 data-section-id="<?php echo $section['id']; ?>"
                                 style="<?php echo $canEdit ? '' : 'cursor: default;'; ?>">
                                <div class="section-header">
                                    <div class="section-title">
                                        <span class="section-number">#<?php echo $index + 1; ?></span>
                                        <?php echo escape($section['title'] ?: getSectionTypeLabel($section['section_type'])); ?>
                                        <span class="section-type"><?php echo escape($section['section_type']); ?></span>
                                        <?php if (!$isVisible): ?>
                                            <span class="badge badge-secondary">Hidden</span>
                                        <?php endif; ?>
                                    </div>
                                    <div class="section-actions">
                                        <?php if ($canEdit): ?>
                                        <button type="button" class="section-action-btn" 
                                                onclick="toggleSectionContent(<?php echo $section['id']; ?>)" 
                                                title="Edit Section">
                                            <i class="fas fa-cog"></i>
                                        </button>
                                        <button type="button" class="section-action-btn" 
                                                onclick="duplicateSection(<?php echo $section['id']; ?>, this)" 
                                                title="Duplicate Section">
                                            <i class="fas fa-copy"></i>
                                        </button>
                                        <button type="button" class="section-action-btn <?php echo $isVisible ? 'visible' : 'hidden'; ?>" 
                                                onclick="toggleSectionVisibility(<?php echo $section['id']; ?>, this)" 
                                                title="<?php echo $isVisible ? 'Hide Section' : 'Show Section'; ?>">
                                            <i class="fas <?php echo $isVisible ? 'fa-eye' : 'fa-eye-slash'; ?>"></i>
                                        </button>
                                        <a href="?id=<?php echo $pageId; ?>&delete_section=<?php echo $section['id']; ?>&csrf_token=<?php echo generateCsrfToken(); ?>" 
                                           class="section-action-btn delete" 
                                           title="Delete"
                                           data-no-confirm="true"
                                           onclick="return confirm('Are you sure?')">
                                            <i class="fas fa-trash"></i>
                                        </a>
                                        <?php endif; ?>
                                    </div>
                                </div>
                                
                                <div class="section-preview">
                                    <?php renderSectionPreview($section); ?>
                                </div>
                                
                                <?php if ($canEdit): ?>
                                <div class="section-content" id="section-content-<?php echo $section['id']; ?>" style="display: none; padding: 16px; border-top: 1px solid var(--border-light); background: var(--bg-secondary);">
                                    <form method="POST">
                                        <input type="hidden" name="csrf_token" value="<?php echo $csrfToken; ?>">
                                        <input type="hidden" name="update_section" value="1">
                                        <input type="hidden" name="section_id" value="<?php echo $section['id']; ?>">
                                        <input type="hidden" name="section_type" value="<?php echo escape($section['section_type']); ?>">
                                        
                                        <div class="form-group">
                                            <label>Section Title</label>
                                            <input type="text" name="section_title" class="form-control" 
                                                   value="<?php echo escape($section['title'] ?? ''); ?>">
                                        </div>
                                        
                                        <div class="form-group">
                                            <label>Content</label>
                                            <textarea name="section_content" class="form-control" rows="3"><?php echo escape($section['content'] ?? ''); ?></textarea>
                                        </div>
                                        
                                        <div class="form-row">
                                            <button type="submit" class="btn btn-primary">
                                                <i class="fas fa-save"></i>
                                                Update Section
                                            </button>
                                        </div>
                                    </form>
                                </div>
                                <?php endif; ?>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php else: ?>
                    <div style="padding: 40px; text-align: center; color: var(--text-muted);">
                        <i class="fas fa-layer-group" style="font-size: 3em; opacity: 0.3;"></i>
                        <p style="margin-top: 16px;">No sections yet. Add your first section above!</p>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>

<!-- Save Template Modal -->
<div id="template-modal" class="modal-overlay" style="display: none;">
    <div class="modal">
        <div class="modal-header">
            <h3><i class="fas fa-save"></i> Save as Template</h3>
            <button class="modal-close" onclick="closeModal(document.getElementById('template-modal'))">&times;</button>
        </div>
        <div class="modal-body">
            <form id="save-template-form">
                <input type="hidden" name="page_id" value="<?php echo $pageId; ?>">
                
                <div class="form-group">
                    <label for="template-name">Template Name *</label>
                    <input type="text" id="template-name" name="name" class="form-control" 
                           placeholder="e.g., Home Page Layout" required>
                </div>
                
                <div class="form-group">
                    <label for="template-description">Description</label>
                    <textarea id="template-description" name="description" class="form-control" 
                              rows="3" placeholder="Describe when to use this template..."></textarea>
                </div>
                
                <div class="form-group">
                    <label class="checkbox-group">
                        <input type="checkbox" id="template-public" name="is_public" value="1">
                        <span>Make this template available to all users</span>
                    </label>
                </div>
            </form>
        </div>
        <div class="modal-footer">
            <button type="button" class="btn btn-secondary" onclick="closeModal(document.getElementById('template-modal'))">
                Cancel
            </button>
            <button type="button" class="btn btn-primary" onclick="saveTemplate()">
                <i class="fas fa-save"></i>
                Save Template
            </button>
        </div>
    </div>
</div>

<!-- Page Permissions Modal (Super Admin Only) -->
<?php if (isSuperAdmin()): ?>
<div id="permissions-modal" class="modal-overlay" style="display: none;">
    <div class="modal" style="max-width: 600px;">
        <div class="modal-header">
            <h3><i class="fas fa-shield-alt"></i> Page Permissions</h3>
            <button class="modal-close" onclick="closeModal(document.getElementById('permissions-modal'))">&times;</button>
        </div>
        <div class="modal-body">
            <p style="margin-bottom: 20px; color: var(--text-secondary);">
                Configure which roles can view and edit this page. Super admins always have full access.
            </p>
            
            <table class="permissions-table">
                <thead>
                    <tr>
                        <th>Role</th>
                        <th>Can Edit</th>
                        <th>Can View</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody id="permissions-tbody">
                    <!-- Populated via AJAX -->
                    <tr><td colspan="4" style="text-align: center;">Loading...</td></tr>
                </tbody>
            </table>
        </div>
        <div class="modal-footer">
            <button type="button" class="btn btn-secondary" onclick="closeModal(document.getElementById('permissions-modal'))">
                Close
            </button>
            <button type="button" class="btn btn-primary save-permissions" onclick="savePermissions()">
                <i class="fas fa-save"></i>
                Save Permissions
            </button>
        </div>
    </div>
</div>
<?php endif; ?>

<!-- Notifications Container -->
<div id="notifications"></div>

<script>
// Make CSRF token available to extended features JS
window.csrfToken = '<?php echo $csrfToken; ?>';

// Toggle section content visibility
function toggleSectionContent(sectionId) {
    const contentEl = document.getElementById('section-content-' + sectionId);
    if (contentEl) {
        contentEl.style.display = contentEl.style.display === 'none' ? 'block' : 'none';
    }
}

// Close modal function
function closeModal(modal) {
    modal.style.display = 'none';
}

// Initialize extended features when DOM is ready
document.addEventListener('DOMContentLoaded', function() {
    // Load extended features JS
    const script = document.createElement('script');
    script.src = '../assets/js/extended-features.js';
    document.head.appendChild(script);
});
</script>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
