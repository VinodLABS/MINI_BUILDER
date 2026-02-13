<?php
/**
 * Template Management Page
 * 
 * Module 3: Template System - UI for managing templates
 * 
 * Features:
 * - View all templates
 * - Apply template to page
 * - Clone/Delete templates
 * - Preview template content
 */

require_once __DIR__ . '/includes/header.php';
require_once __DIR__ . '/../includes/module_helpers.php';

// Only manager+ roles can access templates
requireRole(['super_admin', 'manager']);

// Handle template actions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['delete_template'])) {
        if (!validateCsrfToken($_POST['csrf_token'] ?? '')) {
            setFlash('danger', 'Invalid CSRF token');
        } else {
            $templateId = (int)$_POST['template_id'];
            $template = getTemplateById($templateId);
            
            if ($template && (isSuperAdmin() || $template['created_by'] == $_SESSION['admin_id'])) {
                if (deleteTemplate($templateId)) {
                    logAction($_SESSION['admin_id'], 'template_delete', 'template', $templateId, [
                        'name' => $template['name']
                    ]);
                    setFlash('success', 'Template deleted successfully');
                } else {
                    setFlash('danger', 'Failed to delete template');
                }
            } else {
                setFlash('danger', 'Permission denied');
            }
        }
        redirect('templates.php');
    }
    
    if (isset($_POST['clone_template'])) {
        if (!validateCsrfToken($_POST['csrf_token'] ?? '')) {
            setFlash('danger', 'Invalid CSRF token');
        } else {
            $templateId = (int)$_POST['template_id'];
            $newName = sanitize($_POST['new_name'] ?? '');
            
            $newId = duplicateTemplate($templateId, $newName);
            
            if ($newId) {
                logAction($_SESSION['admin_id'], 'template_clone', 'template', $newId, [
                    'original_id' => $templateId
                ]);
                setFlash('success', 'Template cloned successfully');
            } else {
                setFlash('danger', 'Failed to clone template');
            }
        }
        redirect('templates.php');
    }
}

// Get templates based on role
$isSuperAdmin = isSuperAdmin();
$templates = getAllTemplates(false, $isSuperAdmin ? null : $_SESSION['admin_id']);

$csrfToken = generateCsrfToken();
?>

<div class="dashboard-container fade-in">
    <!-- Page Header -->
    <div class="page-header">
        <div>
            <h1><i class="fas fa-layer-group"></i> Template Library</h1>
            <p class="text-muted">Manage reusable page templates</p>
        </div>
    </div>

    <!-- Template Grid -->
    <div class="template-grid-container">
        <?php if (!empty($templates)): ?>
            <div class="template-grid">
                <?php foreach ($templates as $template): 
                    $sections = json_decode($template['sections_json'], true);
                    $sectionCount = count($sections ?? []);
                ?>
                    <div class="template-card">
                        <div class="template-thumbnail">
                            <i class="fas fa-palette"></i>
                        </div>
                        <div class="template-info">
                            <h4><?php echo escape($template['name']); ?></h4>
                            <p><?php echo escape($template['description'] ?? 'No description'); ?></p>
                            <div class="template-meta">
                                <span>
                                    <i class="fas fa-th-large"></i>
                                    <?php echo $sectionCount; ?> sections
                                </span>
                                <span class="<?php echo $template['is_public'] ? 'template-public-badge' : 'template-private-badge'; ?>">
                                    <?php echo $template['is_public'] ? 'Public' : 'Private'; ?>
                                </span>
                            </div>
                        </div>
                        <div class="template-actions">
                            <button type="button" class="btn btn-sm btn-secondary" 
                                    onclick="previewTemplate(<?php echo $template['id']; ?>)">
                                <i class="fas fa-eye"></i> Preview
                            </button>
                            <?php if (hasMinimumRole('manager')): ?>
                            <button type="button" class="btn btn-sm btn-secondary" 
                                    onclick="cloneTemplate(<?php echo $template['id']; ?>)">
                                <i class="fas fa-copy"></i> Clone
                            </button>
                            <?php endif; ?>
                            <?php if (isSuperAdmin() || $template['created_by'] == $_SESSION['admin_id']): ?>
                            <form method="POST" style="display: inline;" 
                                  onsubmit="return confirm('Delete this template?');">
                                <input type="hidden" name="csrf_token" value="<?php echo $csrfToken; ?>">
                                <input type="hidden" name="template_id" value="<?php echo $template['id']; ?>">
                                <input type="hidden" name="delete_template" value="1">
                                <button type="submit" class="btn btn-sm btn-danger">
                                    <i class="fas fa-trash"></i>
                                </button>
                            </form>
                            <?php endif; ?>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php else: ?>
            <div class="empty-state">
                <i class="fas fa-layer-group" style="font-size: 4em; opacity: 0.3;"></i>
                <h3>No Templates Yet</h3>
                <p>Save a page as a template to get started</p>
                <a href="pages.php" class="btn btn-primary">
                    <i class="fas fa-edit"></i> Edit a Page
                </a>
            </div>
        <?php endif; ?>
    </div>
</div>

<!-- Clone Template Modal -->
<div id="clone-modal" class="modal-overlay" style="display: none;">
    <div class="modal">
        <div class="modal-header">
            <h3><i class="fas fa-copy"></i> Clone Template</h3>
            <button class="modal-close" onclick="closeModal(document.getElementById('clone-modal'))">&times;</button>
        </div>
        <form method="POST">
            <div class="modal-body">
                <input type="hidden" name="csrf_token" value="<?php echo $csrfToken; ?>">
                <input type="hidden" name="clone_template" value="1">
                <input type="hidden" id="clone-template-id" name="template_id" value="">
                
                <div class="form-group">
                    <label for="clone-new-name">New Template Name</label>
                    <input type="text" id="clone-new-name" name="new_name" class="form-control" 
                           placeholder="Copy of...">
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" onclick="closeModal(document.getElementById('clone-modal'))">
                    Cancel
                </button>
                <button type="submit" class="btn btn-primary">
                    <i class="fas fa-copy"></i> Clone Template
                </button>
            </div>
        </form>
    </div>
</div>

<!-- Template Preview Modal -->
<div id="preview-modal" class="modal-overlay" style="display: none;">
    <div class="modal" style="max-width: 700px;">
        <div class="modal-header">
            <h3><i class="fas fa-eye"></i> Template Preview</h3>
            <button class="modal-close" onclick="closeModal(document.getElementById('preview-modal'))">&times;</button>
        </div>
        <div class="modal-body" id="preview-content">
            <div style="text-align: center; padding: 40px;">
                <i class="fas fa-spinner fa-spin"></i> Loading preview...
            </div>
        </div>
        <div class="modal-footer">
            <button type="button" class="btn btn-secondary" onclick="closeModal(document.getElementById('preview-modal'))">
                Close
            </button>
        </div>
    </div>
</div>

<!-- Notifications -->
<div id="notifications"></div>

<script>
// Global functions for template actions
window.cloneTemplate = function(templateId) {
    document.getElementById('clone-template-id').value = templateId;
    document.getElementById('clone-modal').style.display = 'flex';
};

window.previewTemplate = function(templateId) {
    document.getElementById('preview-modal').style.display = 'flex';
    
    // Load preview via AJAX
    fetch('ajax-extended.php?action=get_template_preview&template_id=' + templateId)
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                const sections = data.template.sections || [];
                let html = '<div style="padding: 20px; background: #f8f9fa; border-radius: 8px;">';
                
                if (sections.length === 0) {
                    html += '<p style="text-align: center; color: #6c757d;">This template has no sections</p>';
                } else {
                    sections.forEach((section, index) => {
                        html += '<div style="background: #fff; padding: 16px; margin-bottom: 12px; border-radius: 6px; border: 1px solid #e0e0e0;">';
                        html += '<strong>#' + (index + 1) + ' ' + escapeHtml(section.section_type) + '</strong>';
                        if (section.title) {
                            html += '<br><em>' + escapeHtml(section.title) + '</em>';
                        }
                        if (section.content) {
                            html += '<p style="margin: 8px 0 0 0; color: #666;">' + escapeHtml(section.content.substring(0, 100)) + (section.content.length > 100 ? '...' : '') + '</p>';
                        }
                        html += '</div>';
                    });
                }
                
                html += '</div>';
                document.getElementById('preview-content').innerHTML = html;
            } else {
                document.getElementById('preview-content').innerHTML = 
                    '<div class="alert alert-danger">' + escapeHtml(data.error || 'Failed to load preview') + '</div>';
            }
        })
        .catch(error => {
            console.error('Error loading preview:', error);
            document.getElementById('preview-content').innerHTML = 
                '<div class="alert alert-danger">An error occurred while loading the preview</div>';
        });
};

window.closeModal = function(modal) {
    modal.style.display = 'none';
};

// Show flash messages as notifications
<?php if ($flash = getFlash()): ?>
document.addEventListener('DOMContentLoaded', function() {
    const container = document.getElementById('notifications');
    const notification = document.createElement('div');
    notification.className = 'notification notification-<?php echo $flash['type']; ?>';
    notification.innerHTML = '<span><?php echo escape($flash['message']); ?></span>' +
        '<button class="notification-close">&times;</button>';
    container.appendChild(notification);
    
    notification.querySelector('.notification-close').addEventListener('click', () => {
        notification.remove();
    });
    
    setTimeout(() => notification.remove(), 5000);
});
<?php endif; ?>
</script>

<style>
.template-grid-container {
    padding: 20px 0;
}

.empty-state {
    text-align: center;
    padding: 60px 20px;
    color: var(--text-muted, #6c757d);
}

.empty-state h3 {
    margin: 20px 0 10px;
}

.empty-state p {
    margin-bottom: 20px;
}

.modal-overlay {
    position: fixed;
    top: 0;
    left: 0;
    right: 0;
    bottom: 0;
    background: rgba(0, 0, 0, 0.5);
    display: flex;
    align-items: center;
    justify-content: center;
    z-index: 10000;
}

.modal {
    background: var(--bg-primary, #fff);
    border-radius: 12px;
    width: 90%;
    max-width: 500px;
    max-height: 90vh;
    overflow-y: auto;
}

.modal-header {
    display: flex;
    justify-content: space-between;
    align-items: center;
    padding: 20px;
    border-bottom: 1px solid var(--border-color, #e0e0e0);
}

.modal-header h3 {
    margin: 0;
}

.modal-close {
    background: none;
    border: none;
    font-size: 1.5em;
    cursor: pointer;
    color: var(--text-muted, #6c757d);
}

.modal-body {
    padding: 20px;
}

.modal-footer {
    display: flex;
    justify-content: flex-end;
    gap: 10px;
    padding: 16px 20px;
    border-top: 1px solid var(--border-color, #e0e0e0);
}

#notifications {
    position: fixed;
    top: 20px;
    right: 20px;
    z-index: 9999;
}

.notification {
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 12px;
    padding: 12px 16px;
    background: var(--bg-primary, #fff);
    border-radius: 8px;
    box-shadow: 0 4px 12px rgba(0, 0, 0, 0.15);
    min-width: 280px;
    margin-bottom: 10px;
}

.notification-success {
    border-left: 4px solid var(--success-color, #28a745);
}

.notification-danger {
    border-left: 4px solid #dc3545;
}

.notification-warning {
    border-left: 4px solid var(--warning-color, #ffc107);
}

.notification-info {
    border-left: 4px solid var(--primary-color, #1976d2);
}
</style>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
