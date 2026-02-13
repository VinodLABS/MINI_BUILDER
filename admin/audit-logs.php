<?php
/**
 * Audit Log Viewer
 * 
 * Module 4: Audit Log System - UI for viewing system activity
 * 
 * Features:
 * - View all audit logs
 * - Filter by user, action, date range
 * - Only accessible by super admin
 */

require_once __DIR__ . '/includes/header.php';
require_once __DIR__ . '/../includes/module_helpers.php';
require_once __DIR__ . '/../includes/permissions.php';

// Only super admin can access audit logs
requireRole(['super_admin']);

// Get filter values
$filters = [];
$filters['user_id'] = isset($_GET['user_id']) ? (int)$_GET['user_id'] : null;
$filters['action'] = isset($_GET['action']) ? $_GET['action'] : '';
$filters['target_type'] = isset($_GET['target_type']) ? $_GET['target_type'] : '';
$filters['date_from'] = isset($_GET['date_from']) ? $_GET['date_from'] : '';
$filters['date_to'] = isset($_GET['date_to']) ? $_GET['date_to'] : '';
$filters['limit'] = isset($_GET['limit']) ? min((int)$_GET['limit'], 500) : 100;

// Get audit logs
$logs = getAuditLogs($filters);
$actionTypes = getAuditActionTypes();

// Get users for filter dropdown
$db = getDb();
$stmt = $db->query("SELECT id, username FROM admins ORDER BY username");
$users = $stmt->fetchAll();

$csrfToken = generateCsrfToken();
?>

<div class="dashboard-container fade-in">
    <!-- Page Header -->
    <div class="page-header">
        <div>
            <h1><i class="fas fa-history"></i> Audit Logs</h1>
            <p class="text-muted">Track all system activity and changes</p>
        </div>
        <div class="header-actions">
            <button type="button" class="btn btn-secondary" onclick="exportLogs()">
                <i class="fas fa-download"></i> Export CSV
            </button>
        </div>
    </div>

    <!-- Filters -->
    <div class="audit-filters">
        <form method="GET" class="filter-form">
            <div class="filter-row">
                <div class="filter-group">
                    <label>User</label>
                    <select name="user_id" id="audit-filter-user" class="form-control">
                        <option value="">All Users</option>
                        <?php foreach ($users as $user): ?>
                            <option value="<?php echo $user['id']; ?>" 
                                    <?php echo $filters['user_id'] == $user['id'] ? 'selected' : ''; ?>>
                                <?php echo escape($user['username']); ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                
                <div class="filter-group">
                    <label>Action</label>
                    <select name="action" id="audit-filter-action" class="form-control">
                        <option value="">All Actions</option>
                        <?php foreach ($actionTypes as $action): ?>
                            <option value="<?php echo escape($action); ?>" 
                                    <?php echo $filters['action'] == $action ? 'selected' : ''; ?>>
                                <?php echo escape(getAuditActionLabel($action)); ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                
                <div class="filter-group">
                    <label>Target Type</label>
                    <select name="target_type" id="audit-filter-type" class="form-control">
                        <option value="">All Types</option>
                        <option value="page" <?php echo $filters['target_type'] == 'page' ? 'selected' : ''; ?>>Page</option>
                        <option value="section" <?php echo $filters['target_type'] == 'section' ? 'selected' : ''; ?>>Section</option>
                        <option value="template" <?php echo $filters['target_type'] == 'template' ? 'selected' : ''; ?>>Template</option>
                        <option value="user" <?php echo $filters['target_type'] == 'user' ? 'selected' : ''; ?>>User</option>
                    </select>
                </div>
                
                <div class="filter-group">
                    <label>From Date</label>
                    <input type="date" name="date_from" id="audit-date-from" 
                           class="form-control" value="<?php echo escape($filters['date_from']); ?>">
                </div>
                
                <div class="filter-group">
                    <label>To Date</label>
                    <input type="date" name="date_to" id="audit-date-to" 
                           class="form-control" value="<?php echo escape($filters['date_to']); ?>">
                </div>
                
                <div class="filter-group filter-actions">
                    <button type="submit" class="btn btn-primary">
                        <i class="fas fa-filter"></i> Filter
                    </button>
                    <a href="audit-logs.php" class="btn btn-secondary">
                        <i class="fas fa-times"></i> Clear
                    </a>
                </div>
            </div>
        </form>
    </div>

    <!-- Audit Logs Table -->
    <div class="audit-panel">
        <div class="audit-results-header">
            <span><?php echo count($logs); ?> entries found</span>
        </div>
        
        <div class="audit-table-container">
            <?php if (!empty($logs)): ?>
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
                        <?php foreach ($logs as $log): 
                            $details = $log['details'] ? json_decode($log['details'], true) : [];
                        ?>
                            <tr>
                                <td>
                                    <span class="timestamp"><?php echo formatDate($log['created_at'], 'M d, Y H:i:s'); ?></span>
                                </td>
                                <td>
                                    <?php if ($log['username']): ?>
                                        <span class="user-badge">
                                            <i class="fas fa-user"></i>
                                            <?php echo escape($log['username']); ?>
                                        </span>
                                    <?php else: ?>
                                        <span class="system-badge">System</span>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <span class="action-badge action-<?php echo escape($log['action']); ?>">
                                        <?php echo escape(getAuditActionLabel($log['action'])); ?>
                                    </span>
                                </td>
                                <td>
                                    <span class="target-type"><?php echo escape($log['target_type']); ?></span>
                                    <?php if ($log['target_id']): ?>
                                        #<?php echo (int)$log['target_id']; ?>
                                    <?php endif; ?>
                                </td>
                                <td class="details-cell">
                                    <?php if (!empty($details)): ?>
                                        <div class="details-popover">
                                            <button type="button" class="details-btn" 
                                                    onclick="showDetails(<?php echo htmlspecialchars(json_encode($details), ENT_QUOTES, 'UTF-8'); ?>)">
                                                <i class="fas fa-info-circle"></i>
                                                View Details
                                            </button>
                                        </div>
                                    <?php else: ?>
                                        <span class="no-details">-</span>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <span class="ip-address"><?php echo escape($log['ip_address'] ?? '-'); ?></span>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            <?php else: ?>
                <div class="audit-empty">
                    <i class="fas fa-inbox" style="font-size: 3em; opacity: 0.3;"></i>
                    <p>No audit logs found matching your criteria</p>
                </div>
            <?php endif; ?>
        </div>
    </div>
</div>

<!-- Details Modal -->
<div id="details-modal" class="modal-overlay" style="display: none;">
    <div class="modal" style="max-width: 500px;">
        <div class="modal-header">
            <h3><i class="fas fa-info-circle"></i> Action Details</h3>
            <button class="modal-close" onclick="closeModal(document.getElementById('details-modal'))">&times;</button>
        </div>
        <div class="modal-body">
            <pre id="details-content" style="background: #f8f9fa; padding: 16px; border-radius: 6px; overflow-x: auto; font-size: 0.9em;"></pre>
        </div>
        <div class="modal-footer">
            <button type="button" class="btn btn-secondary" onclick="closeModal(document.getElementById('details-modal'))">
                Close
            </button>
        </div>
    </div>
</div>

<script>
window.showDetails = function(details) {
    const json = JSON.stringify(details, null, 2);
    document.getElementById('details-content').textContent = json;
    document.getElementById('details-modal').style.display = 'flex';
};

window.closeModal = function(modal) {
    modal.style.display = 'none';
};

window.exportLogs = function() {
    const params = new URLSearchParams(window.location.search);
    params.set('export', 'csv');
    window.location.href = '?' + params.toString();
};

// Close modal on outside click
document.addEventListener('click', function(e) {
    if (e.target.classList.contains('modal-overlay')) {
        e.target.style.display = 'none';
    }
});
</script>

<style>
.page-header {
    display: flex;
    justify-content: space-between;
    align-items: center;
    margin-bottom: 24px;
}

.page-header h1 {
    margin: 0;
    font-size: 1.5em;
}

.page-header .text-muted {
    margin: 4px 0 0 0;
    color: var(--text-muted, #6c757d);
}

.audit-filters {
    background: var(--bg-primary, #fff);
    border: 1px solid var(--border-color, #e0e0e0);
    border-radius: 8px;
    padding: 16px;
    margin-bottom: 20px;
}

.filter-form {
    margin: 0;
}

.filter-row {
    display: flex;
    flex-wrap: wrap;
    gap: 16px;
    align-items: flex-end;
}

.filter-group {
    display: flex;
    flex-direction: column;
    gap: 4px;
}

.filter-group label {
    font-size: 0.85em;
    font-weight: 500;
    color: var(--text-secondary, #6c757d);
}

.filter-group.filter-actions {
    flex-direction: row;
    align-items: flex-end;
    margin-left: auto;
}

.filter-group .form-control {
    min-width: 150px;
}

.audit-panel {
    background: var(--bg-primary, #fff);
    border: 1px solid var(--border-color, #e0e0e0);
    border-radius: 8px;
    overflow: hidden;
}

.audit-results-header {
    padding: 12px 16px;
    background: var(--bg-secondary, #f8f9fa);
    border-bottom: 1px solid var(--border-color, #e0e0e0);
    font-size: 0.9em;
    color: var(--text-secondary, #6c757d);
}

.audit-table-container {
    overflow-x: auto;
}

.audit-table {
    width: 100%;
    border-collapse: collapse;
    font-size: 0.9em;
}

.audit-table th,
.audit-table td {
    padding: 12px 16px;
    text-align: left;
    border-bottom: 1px solid var(--border-color, #e0e0e0);
}

.audit-table th {
    background: var(--bg-secondary, #f8f9fa);
    font-weight: 600;
    white-space: nowrap;
}

.audit-table tr:hover {
    background: var(--bg-secondary, #f8f9fa);
}

.audit-table .timestamp {
    font-family: monospace;
    font-size: 0.9em;
}

.user-badge {
    display: inline-flex;
    align-items: center;
    gap: 4px;
}

.system-badge {
    color: var(--text-muted, #6c757d);
    font-style: italic;
}

.action-badge {
    display: inline-block;
    padding: 3px 8px;
    border-radius: 4px;
    font-size: 0.85em;
    font-weight: 500;
    background: var(--primary-light, #e3f2fd);
    color: var(--primary-color, #1976d2);
}

.target-type {
    text-transform: capitalize;
    color: var(--text-secondary, #6c757d);
}

.details-cell {
    max-width: 200px;
}

.details-btn {
    padding: 4px 8px;
    border: 1px solid var(--border-color, #e0e0e0);
    background: transparent;
    border-radius: 4px;
    cursor: pointer;
    font-size: 0.85em;
    transition: all 0.2s;
}

.details-btn:hover {
    background: var(--bg-secondary, #f8f9fa);
}

.no-details {
    color: var(--text-muted, #6c757d);
}

.ip-address {
    font-family: monospace;
    font-size: 0.9em;
    color: var(--text-secondary, #6c757d);
}

.audit-empty {
    padding: 60px 20px;
    text-align: center;
    color: var(--text-muted, #6c757d);
}

.audit-empty p {
    margin-top: 16px;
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

pre {
    margin: 0;
    white-space: pre-wrap;
    word-wrap: break-word;
}
</style>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
