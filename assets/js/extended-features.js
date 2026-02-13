/**
 * Extended Features JavaScript
 * 
 * Handles:
 * - Module 1: Drag & Drop Section Manager
 * - Module 2: Page Permissions UI
 * - Module 3: Template System UI
 * - Module 4: Audit Log Viewer
 */

(function() {
    'use strict';

    // =========================================================================
    // MODULE 1: DRAG & DROP SECTION MANAGER
    // =========================================================================

    /**
     * Initialize drag and drop for sections
     */
    function initSectionDragDrop() {
        const sectionList = document.getElementById('section-list');
        if (!sectionList) return;

        // Make sections draggable
        const sections = sectionList.querySelectorAll('.section-item');
        sections.forEach(section => {
            section.setAttribute('draggable', 'true');
            section.classList.add('draggable');
        });

        // Drag events
        sectionList.addEventListener('dragstart', handleDragStart);
        sectionList.addEventListener('dragover', handleDragOver);
        sectionList.addEventListener('drop', handleDrop);
        sectionList.addEventListener('dragend', handleDragEnd);
        sectionList.addEventListener('dragenter', handleDragEnter);
        sectionList.addEventListener('dragleave', handleDragLeave);
    }

    let draggedItem = null;

    function handleDragStart(e) {
        draggedItem = this;
        this.classList.add('dragging');
        e.dataTransfer.effectAllowed = 'move';
        e.dataTransfer.setData('text/html', this.innerHTML);
    }

    function handleDragOver(e) {
        e.preventDefault();
        e.dataTransfer.dropEffect = 'move';
    }

    function handleDrop(e) {
        e.preventDefault();
        if (this !== draggedItem) {
            // Get all sections
            const sections = Array.from(this.parentNode.children);
            const draggedIndex = sections.indexOf(draggedItem);
            const targetIndex = sections.indexOf(this);

            // Swap in DOM
            if (draggedIndex < targetIndex) {
                this.parentNode.insertBefore(draggedItem, this.nextSibling);
            } else {
                this.parentNode.insertBefore(draggedItem, this);
            }

            // Save new order
            saveSectionOrder();
        }
    }

    function handleDragEnd(e) {
        this.classList.remove('dragging');
        document.querySelectorAll('.section-item').forEach(item => {
            item.classList.remove('drag-over');
        });
    }

    function handleDragEnter(e) {
        e.preventDefault();
        this.classList.add('drag-over');
    }

    function handleDragLeave(e) {
        this.classList.remove('drag-over');
    }

    /**
     * Save section order to server
     */
    function saveSectionOrder() {
        const sections = document.querySelectorAll('.section-item');
        const positions = [];

        sections.forEach((section, index) => {
            const sectionId = section.dataset.sectionId;
            positions.push({
                section_id: sectionId,
                position: index
            });
        });

        const pageId = document.querySelector('input[name="page_id"]')?.value || 
                      new URLSearchParams(window.location.search).get('id');

        fetch('ajax-extended.php', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/x-www-form-urlencoded'
            },
            body: new URLSearchParams({
                action: 'reorder_sections',
                page_id: pageId,
                positions: JSON.stringify(positions),
                csrf_token: window.csrfToken || ''
            })
        })
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                showNotification('Sections reordered successfully', 'success');
                // Update section numbers
                updateSectionNumbers();
            } else {
                showNotification(data.error || 'Failed to reorder sections', 'error');
            }
        })
        .catch(error => {
            console.error('Error reordering sections:', error);
            showNotification('An error occurred', 'error');
        });
    }

    /**
     * Update section number displays
     */
    function updateSectionNumbers() {
        const sections = document.querySelectorAll('.section-item');
        sections.forEach((section, index) => {
            const numberEl = section.querySelector('.section-number');
            if (numberEl) {
                numberEl.textContent = '#' + (index + 1);
            }
        });
    }

    /**
     * Duplicate a section
     */
    function duplicateSection(sectionId, button) {
        if (!confirm('Duplicate this section?')) return;

        fetch('ajax-extended.php', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/x-www-form-urlencoded'
            },
            body: new URLSearchParams({
                action: 'duplicate_section',
                section_id: sectionId,
                csrf_token: window.csrfToken || ''
            })
        })
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                showNotification('Section duplicated', 'success');
                // Reload page to show new section
                setTimeout(() => {
                    window.location.reload();
                }, 500);
            } else {
                showNotification(data.error || 'Failed to duplicate section', 'error');
            }
        })
        .catch(error => {
            console.error('Error duplicating section:', error);
            showNotification('An error occurred', 'error');
        });
    }

    /**
     * Toggle section visibility
     */
    function toggleSectionVisibility(sectionId, button) {
        const isVisible = button.classList.contains('visible');
        const newState = !isVisible;

        fetch('ajax-extended.php', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/x-www-form-urlencoded'
            },
            body: new URLSearchParams({
                action: 'toggle_section_visibility',
                section_id: sectionId,
                visibility: newState,
                csrf_token: window.csrfToken || ''
            })
        })
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                // Update button appearance
                button.classList.toggle('visible', data.is_visible);
                button.classList.toggle('hidden', !data.is_visible);
                button.title = data.is_visible ? 'Hide Section' : 'Show Section';
                
                // Update section preview
                const sectionEl = document.querySelector(`[data-section-id="${sectionId}"]`);
                if (sectionEl) {
                    sectionEl.classList.toggle('section-hidden', !data.is_visible);
                }
                
                showNotification('Visibility updated', 'success');
            } else {
                showNotification(data.error || 'Failed to update visibility', 'error');
            }
        })
        .catch(error => {
            console.error('Error toggling visibility:', error);
            showNotification('An error occurred', 'error');
        });
    }


    // =========================================================================
    // MODULE 2: PAGE PERMISSIONS UI
    // =========================================================================

    /**
     * Initialize page permissions modal
     */
    function initPagePermissions() {
        const modal = document.getElementById('permissions-modal');
        if (!modal) return;

        // Open permissions modal
        const openBtn = document.getElementById('open-permissions');
        if (openBtn) {
            openBtn.addEventListener('click', () => {
                openPermissionsModal();
            });
        }

        // Close modal
        const closeBtn = modal.querySelector('.modal-close');
        if (closeBtn) {
            closeBtn.addEventListener('click', () => {
                closeModal(modal);
            });
        }

        // Save permissions
        const saveBtn = modal.querySelector('.save-permissions');
        if (saveBtn) {
            saveBtn.addEventListener('click', () => {
                savePermissions();
            });
        }
    }

    /**
     * Open permissions modal and load data
     */
    function openPermissionsModal() {
        const modal = document.getElementById('permissions-modal');
        const pageId = document.querySelector('input[name="page_id"]')?.value || 
                      new URLSearchParams(window.location.search).get('id');

        if (!pageId) {
            showNotification('Page ID not found', 'error');
            return;
        }

        // Show modal
        modal.style.display = 'flex';

        // Load permissions
        fetch('ajax-extended.php', {
            method: 'GET',
            headers: {
                'Content-Type': 'application/x-www-form-urlencoded'
            },
            body: new URLSearchParams({
                action: 'get_page_permissions',
                page_id: pageId
            })
        })
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                renderPermissionsTable(data.permissions);
            } else {
                showNotification(data.error || 'Failed to load permissions', 'error');
            }
        })
        .catch(error => {
            console.error('Error loading permissions:', error);
            showNotification('An error occurred', 'error');
        });
    }

    /**
     * Render permissions table
     */
    function renderPermissionsTable(permissions) {
        const tbody = document.getElementById('permissions-tbody');
        if (!tbody) return;

        tbody.innerHTML = '';

        const roles = ['super_admin', 'manager', 'hr', 'staff'];
        const roleLabels = {
            'super_admin': 'Super Admin',
            'manager': 'Manager',
            'hr': 'HR',
            'staff': 'Staff'
        };

        roles.forEach(role => {
            const perm = permissions[role] || {};
            const row = document.createElement('tr');
            row.innerHTML = `
                <td><strong>${roleLabels[role]}</strong></td>
                <td>
                    <input type="checkbox" 
                           class="perm-edit" 
                           data-role="${role}"
                           ${perm.can_edit ? 'checked' : ''}>
                </td>
                <td>
                    <input type="checkbox" 
                           class="perm-view" 
                           data-role="${role}"
                           ${perm.can_view ? 'checked' : ''}>
                </td>
                <td>
                    <button class="btn btn-sm btn-secondary delete-perm" 
                            data-role="${role}">
                        Reset to Default
                    </button>
                </td>
            `;
            tbody.appendChild(row);
        });

        // Add event listeners to delete buttons
        tbody.querySelectorAll('.delete-perm').forEach(btn => {
            btn.addEventListener('click', () => {
                deletePermission(btn.dataset.role);
            });
        });
    }

    /**
     * Save permissions
     */
    function savePermissions() {
        const pageId = document.querySelector('input[name="page_id"]')?.value || 
                      new URLSearchParams(window.location.search).get('id');

        if (!pageId) {
            showNotification('Page ID not found', 'error');
            return;
        }

        const permissions = [];
        document.querySelectorAll('#permissions-tbody tr').forEach(row => {
            const role = row.querySelector('input').dataset.role;
            const canEdit = row.querySelector('.perm-edit').checked;
            const canView = row.querySelector('.perm-view').checked;

            permissions.push({ role, canEdit, canView });
        });

        fetch('ajax-extended.php', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/x-www-form-urlencoded'
            },
            body: new URLSearchParams({
                action: 'save_page_permission',
                page_id: pageId,
                permissions: JSON.stringify(permissions),
                csrf_token: window.csrfToken || ''
            })
        })
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                showNotification('Permissions saved', 'success');
                closeModal(document.getElementById('permissions-modal'));
            } else {
                showNotification(data.error || 'Failed to save permissions', 'error');
            }
        })
        .catch(error => {
            console.error('Error saving permissions:', error);
            showNotification('An error occurred', 'error');
        });
    }

    /**
     * Delete permission for a role
     */
    function deletePermission(role) {
        const pageId = document.querySelector('input[name="page_id"]')?.value || 
                      new URLSearchParams(window.location.search).get('id');

        if (!confirm(`Reset ${role} permissions to default?`)) return;

        fetch('ajax-extended.php', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/x-www-form-urlencoded'
            },
            body: new URLSearchParams({
                action: 'delete_page_permission',
                page_id: pageId,
                role: role,
                csrf_token: window.csrfToken || ''
            })
        })
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                showNotification('Permission reset', 'success');
                openPermissionsModal(); // Reload
            } else {
                showNotification(data.error || 'Failed to reset permission', 'error');
            }
        })
        .catch(error => {
            console.error('Error deleting permission:', error);
            showNotification('An error occurred', 'error');
        });
    }


    // =========================================================================
    // MODULE 3: TEMPLATE SYSTEM UI
    // =========================================================================

    /**
     * Initialize template system
     */
    function initTemplateSystem() {
        // Save as template button
        const saveBtn = document.getElementById('save-as-template');
        if (saveBtn) {
            saveBtn.addEventListener('click', () => {
                openTemplateModal();
            });
        }

        // Template modal
        const modal = document.getElementById('template-modal');
        if (modal) {
            const closeBtn = modal.querySelector('.modal-close');
            if (closeBtn) {
                closeBtn.addEventListener('click', () => {
                    closeModal(modal);
                });
            }

            // Save template form
            const form = document.getElementById('save-template-form');
            if (form) {
                form.addEventListener('submit', (e) => {
                    e.preventDefault();
                    saveTemplate();
                });
            }
        }

        // Load template buttons
        document.querySelectorAll('.load-template-btn').forEach(btn => {
            btn.addEventListener('click', () => {
                loadTemplate(btn.dataset.templateId);
            });
        });
    }

    /**
     * Open template modal
     */
    function openTemplateModal() {
        const modal = document.getElementById('template-modal');
        if (!modal) return;

        modal.style.display = 'flex';
        document.getElementById('template-name').focus();
    }

    /**
     * Save page as template
     */
    function saveTemplate() {
        const pageId = document.querySelector('input[name="page_id"]')?.value || 
                      new URLSearchParams(window.location.search).get('id');

        if (!pageId) {
            showNotification('Page ID not found', 'error');
            return;
        }

        const name = document.getElementById('template-name').value.trim();
        const description = document.getElementById('template-description').value.trim();
        const isPublic = document.getElementById('template-public').checked;

        if (!name) {
            showNotification('Template name is required', 'error');
            return;
        }

        fetch('ajax-extended.php', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/x-www-form-urlencoded'
            },
            body: new URLSearchParams({
                action: 'save_template',
                page_id: pageId,
                name: name,
                description: description,
                is_public: isPublic,
                csrf_token: window.csrfToken || ''
            })
        })
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                showNotification('Template saved successfully', 'success');
                closeModal(document.getElementById('template-modal'));
                document.getElementById('template-name').value = '';
                document.getElementById('template-description').value = '';
            } else {
                showNotification(data.error || 'Failed to save template', 'error');
            }
        })
        .catch(error => {
            console.error('Error saving template:', error);
            showNotification('An error occurred', 'error');
        });
    }

    /**
     * Load template onto page
     */
    function loadTemplate(templateId) {
        const pageId = document.querySelector('input[name="page_id"]')?.value || 
                      new URLSearchParams(window.location.search).get('id');

        if (!confirm('Apply this template? This will add all template sections to your page.')) {
            return;
        }

        fetch('ajax-extended.php', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/x-www-form-urlencoded'
            },
            body: new URLSearchParams({
                action: 'load_template',
                template_id: templateId,
                page_id: pageId,
                csrf_token: window.csrfToken || ''
            })
        })
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                showNotification('Template applied successfully', 'success');
                setTimeout(() => {
                    window.location.reload();
                }, 500);
            } else {
                showNotification(data.error || 'Failed to apply template', 'error');
            }
        })
        .catch(error => {
            console.error('Error loading template:', error);
            showNotification('An error occurred', 'error');
        });
    }

    /**
     * Clone a template
     */
    function cloneTemplate(templateId, newName) {
        fetch('ajax-extended.php', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/x-www-form-urlencoded'
            },
            body: new URLSearchParams({
                action: 'clone_template',
                template_id: templateId,
                new_name: newName || null,
                csrf_token: window.csrfToken || ''
            })
        })
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                showNotification('Template cloned', 'success');
                // Refresh template list if visible
                if (typeof refreshTemplateList === 'function') {
                    refreshTemplateList();
                }
            } else {
                showNotification(data.error || 'Failed to clone template', 'error');
            }
        })
        .catch(error => {
            console.error('Error cloning template:', error);
            showNotification('An error occurred', 'error');
        });
    }

    /**
     * Delete a template
     */
    function deleteTemplate(templateId) {
        if (!confirm('Delete this template? This cannot be undone.')) {
            return;
        }

        fetch('ajax-extended.php', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/x-www-form-urlencoded'
            },
            body: new URLSearchParams({
                action: 'delete_template',
                template_id: templateId,
                csrf_token: window.csrfToken || ''
            })
        })
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                showNotification('Template deleted', 'success');
                // Refresh template list if visible
                if (typeof refreshTemplateList === 'function') {
                    refreshTemplateList();
                }
            } else {
                showNotification(data.error || 'Failed to delete template', 'error');
            }
        })
        .catch(error => {
            console.error('Error deleting template:', error);
            showNotification('An error occurred', 'error');
        });
    }


    // =========================================================================
    // MODULE 4: AUDIT LOG VIEWER
    // =========================================================================

    /**
     * Initialize audit log viewer
     */
    function initAuditLogs() {
        const container = document.getElementById('audit-logs-container');
        if (!container) return;

        // Filter handlers
        document.getElementById('audit-filter-user')?.addEventListener('change', loadAuditLogs);
        document.getElementById('audit-filter-action')?.addEventListener('change', loadAuditLogs);
        document.getElementById('audit-filter-type')?.addEventListener('change', loadAuditLogs);
        document.getElementById('audit-date-from')?.addEventListener('change', loadAuditLogs);
        document.getElementById('audit-date-to')?.addEventListener('change', loadAuditLogs);

        // Load initial logs
        loadAuditLogs();
    }

    /**
     * Load audit logs with filters
     */
    function loadAuditLogs() {
        const container = document.getElementById('audit-logs-container');
        if (!container) return;

        const params = new URLSearchParams({
            action: 'get_audit_logs'
        });

        const userFilter = document.getElementById('audit-filter-user')?.value;
        const actionFilter = document.getElementById('audit-filter-action')?.value;
        const typeFilter = document.getElementById('audit-filter-type')?.value;
        const dateFrom = document.getElementById('audit-date-from')?.value;
        const dateTo = document.getElementById('audit-date-to')?.value;

        if (userFilter) params.append('user_id', userFilter);
        if (actionFilter) params.append('action', actionFilter);
        if (typeFilter) params.append('target_type', typeFilter);
        if (dateFrom) params.append('date_from', dateFrom);
        if (dateTo) params.append('date_to', dateTo);

        container.innerHTML = '<div class="loading">Loading audit logs...</div>';

        fetch('ajax-extended.php', {
            method: 'GET',
            headers: {
                'Content-Type': 'application/x-www-form-urlencoded'
            },
            body: params
        })
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                renderAuditLogs(data.logs);
                populateActionFilter(data.action_types);
            } else {
                container.innerHTML = '<div class="error">Failed to load audit logs</div>';
                showNotification(data.error || 'Failed to load logs', 'error');
            }
        })
        .catch(error => {
            console.error('Error loading audit logs:', error);
            container.innerHTML = '<div class="error">An error occurred</div>';
        });
    }

    /**
     * Render audit logs table
     */
    function renderAuditLogs(logs) {
        const container = document.getElementById('audit-logs-container');
        if (!container) return;

        if (!logs || logs.length === 0) {
            container.innerHTML = '<div class="no-logs">No audit logs found</div>';
            return;
        }

        let html = `
            <table class="audit-table">
                <thead>
                    <tr>
                        <th>Timestamp</th>
                        <th>User</th>
                        <th>Action</th>
                        <th>Target</th>
                        <th>Details</th>
                        <th>IP Address</th>
                    </tr>
                </thead>
                <tbody>
        `;

        logs.forEach(log => {
            const details = log.details ? JSON.parse(log.details) : {};
            html += `
                <tr>
                    <td>${formatDate(log.created_at)}</td>
                    <td>${escapeHtml(log.username || 'System')}</td>
                    <td><span class="action-badge">${escapeHtml(log.action)}</span></td>
                    <td>${escapeHtml(log.target_type)} #${log.target_id || '-'}</td>
                    <td>${formatDetails(details)}</td>
                    <td>${escapeHtml(log.ip_address || '-')}</td>
                </tr>
            `;
        });

        html += '</tbody></table>';
        container.innerHTML = html;
    }

    /**
     * Format audit log details
     */
    function formatDetails(details) {
        if (!details || Object.keys(details).length === 0) return '-';
        
        const parts = [];
        for (const [key, value] of Object.entries(details)) {
            parts.push(`${escapeHtml(key)}: ${escapeHtml(String(value))}`);
        }
        
        return `<span class="details-text" title="${parts.join(', ')}">${parts.slice(0, 2).join(', ')}${parts.length > 2 ? '...' : ''}</span>`;
    }

    /**
     * Populate action filter dropdown
     */
    function populateActionFilter(actions) {
        const select = document.getElementById('audit-filter-action');
        if (!select) return;

        const currentValue = select.value;
        select.innerHTML = '<option value="">All Actions</option>';
        
        actions.forEach(action => {
            select.innerHTML += `<option value="${action}">${action}</option>`;
        });
        
        select.value = currentValue;
    }


    // =========================================================================
    // UTILITY FUNCTIONS
    // =========================================================================

    /**
     * Show notification message
     */
    function showNotification(message, type = 'info') {
        const container = document.getElementById('notifications');
        if (!container) {
            // Fallback to alert if no container
            alert(message);
            return;
        }

        const notification = document.createElement('div');
        notification.className = `notification notification-${type}`;
        notification.innerHTML = `
            <span>${escapeHtml(message)}</span>
            <button class="notification-close">&times;</button>
        `;

        container.appendChild(notification);

        // Auto remove after 5 seconds
        setTimeout(() => {
            notification.remove();
        }, 5000);

        // Close button
        notification.querySelector('.notification-close').addEventListener('click', () => {
            notification.remove();
        });
    }

    /**
     * Close modal
     */
    function closeModal(modal) {
        modal.style.display = 'none';
    }

    /**
     * Format date for display
     */
    function formatDate(dateString) {
        const date = new Date(dateString);
        return date.toLocaleString();
    }

    /**
     * Escape HTML
     */
    function escapeHtml(text) {
        if (!text) return '';
        const div = document.createElement('div');
        div.textContent = text;
        return div.innerHTML;
    }


    // =========================================================================
    // INITIALIZATION
    // =========================================================================

    document.addEventListener('DOMContentLoaded', function() {
        // Initialize all features
        initSectionDragDrop();
        initPagePermissions();
        initTemplateSystem();
        initAuditLogs();
        
        // Set CSRF token for AJAX requests
        window.csrfToken = document.querySelector('input[name="csrf_token"]')?.value || '';
    });

})();
