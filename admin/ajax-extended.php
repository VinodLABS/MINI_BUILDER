<?php
/**
 * Extended Features AJAX Handler
 * 
 * Handles AJAX requests for:
 * - Module 1: Section Manager (reorder, duplicate, visibility)
 * - Module 2: Page Permissions
 * - Module 3: Template System
 * - Module 4: Audit Log viewing
 * 
 * Security: All endpoints require authentication and proper permissions
 */

// Start session
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// CORS headers
header('Access-Control-Allow-Credentials: true');
header('Access-Control-Allow-Origin: ' . (isset($_SERVER['HTTP_ORIGIN']) ? $_SERVER['HTTP_ORIGIN'] : '*'));
header('Access-Control-Allow-Methods: POST, GET, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type');
header('Content-Type: application/json');

// Handle preflight
if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    exit;
}

// Authentication check
if (!isset($_SESSION['admin_id'])) {
    echo json_encode(['success' => false, 'error' => 'Unauthorized']);
    exit;
}

// Include required files
require_once __DIR__ . '/../database/connection.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/module_helpers.php';
require_once __DIR__ . '/../includes/permissions.php';

// Get action
$action = isset($_POST['action']) ? $_POST['action'] : (isset($_GET['action']) ? $_GET['action'] : '');

// CSRF protection for POST requests
if ($_SERVER['REQUEST_METHOD'] === 'POST' && !validateCsrfToken($_POST['csrf_token'] ?? '')) {
    echo json_encode(['success' => false, 'error' => 'Invalid CSRF token']);
    exit;
}

// Route the request
switch ($action) {
    
    // ========================================================================
    // MODULE 1: SECTION MANAGER AJAX HANDLERS
    // ========================================================================
    
    case 'reorder_sections':
        handleReorderSections();
        break;
        
    case 'duplicate_section':
        handleDuplicateSection();
        break;
        
    case 'toggle_section_visibility':
        handleToggleVisibility();
        break;
        
    // ========================================================================
    // MODULE 2: PAGE PERMISSIONS AJAX HANDLERS
    // ========================================================================
    
    case 'get_page_permissions':
        handleGetPagePermissions();
        break;
        
    case 'save_page_permission':
        handleSavePagePermission();
        break;
        
    case 'delete_page_permission':
        handleDeletePagePermission();
        break;
        
    // ========================================================================
    // MODULE 3: TEMPLATE SYSTEM AJAX HANDLERS
    // ========================================================================
    
    case 'get_templates':
        handleGetTemplates();
        break;
        
    case 'save_template':
        handleSaveTemplate();
        break;
        
    case 'load_template':
        handleLoadTemplate();
        break;
        
    case 'delete_template':
        handleDeleteTemplate();
        break;
        
    case 'clone_template':
        handleCloneTemplate();
        break;
        
    case 'get_template_preview':
        handleGetTemplatePreview();
        break;
        
    // ========================================================================
    // MODULE 4: AUDIT LOG AJAX HANDLERS
    // ========================================================================
    
    case 'get_audit_logs':
        handleGetAuditLogs();
        break;
        
    case 'get_audit_stats':
        handleGetAuditStats();
        break;
        
    default:
        echo json_encode(['success' => false, 'error' => 'Invalid action: ' . $action]);
}

// ============================================================================
// MODULE 1: SECTION MANAGER HANDLERS
// ============================================================================

/**
 * Handle section reordering via drag & drop
 */
function handleReorderSections() {
    $pageId = isset($_POST['page_id']) ? (int)$_POST['page_id'] : 0;
    $positions = isset($_POST['positions']) ? $_POST['positions'] : [];
    
    if (!$pageId || empty($positions)) {
        echo json_encode(['success' => false, 'error' => 'Invalid parameters']);
        return;
    }
    
    // Check permission
    if (!canEditPage($pageId)) {
        echo json_encode(['success' => false, 'error' => 'Permission denied']);
        return;
    }
    
    // Convert positions array
    $positionMap = [];
    foreach ($positions as $item) {
        if (isset($item['section_id']) && isset($item['position'])) {
            $positionMap[(int)$item['section_id']] = (int)$item['position'];
        }
    }
    
    // Update positions
    $result = updateMultipleSectionPositions($positionMap);
    
    if ($result) {
        // Log the action
        $userId = $_SESSION['admin_id'];
        logAction($userId, 'section_reorder', 'page', $pageId, [
            'sections_count' => count($positionMap)
        ]);
        
        echo json_encode(['success' => true, 'message' => 'Sections reordered successfully']);
    } else {
        echo json_encode(['success' => false, 'error' => 'Failed to reorder sections']);
    }
}

/**
 * Handle section duplication
 */
function handleDuplicateSection() {
    $sectionId = isset($_POST['section_id']) ? (int)$_POST['section_id'] : 0;
    
    if (!$sectionId) {
        echo json_encode(['success' => false, 'error' => 'Invalid section ID']);
        return;
    }
    
    // Get section to check page permissions
    $section = getSectionById($sectionId);
    if (!$section) {
        echo json_encode(['success' => false, 'error' => 'Section not found']);
        return;
    }
    
    if (!canEditPage($section['page_id'])) {
        echo json_encode(['success' => false, 'error' => 'Permission denied']);
        return;
    }
    
    // Duplicate the section
    $newSectionId = duplicateSection($sectionId);
    
    if ($newSectionId) {
        // Log the action
        $userId = $_SESSION['admin_id'];
        logAction($userId, 'section_duplicate', 'section', $newSectionId, [
            'original_section_id' => $sectionId,
            'page_id' => $section['page_id']
        ]);
        
        echo json_encode([
            'success' => true, 
            'message' => 'Section duplicated successfully',
            'new_section_id' => $newSectionId
        ]);
    } else {
        echo json_encode(['success' => false, 'error' => 'Failed to duplicate section']);
    }
}

/**
 * Handle section visibility toggle
 */
function handleToggleVisibility() {
    $sectionId = isset($_POST['section_id']) ? (int)$_POST['section_id'] : 0;
    $visibility = isset($_POST['visibility']) ? (bool)$_POST['visibility'] : null;
    
    if (!$sectionId) {
        echo json_encode(['success' => false, 'error' => 'Invalid section ID']);
        return;
    }
    
    // Get section to check permissions
    $section = getSectionById($sectionId);
    if (!$section) {
        echo json_encode(['success' => false, 'error' => 'Section not found']);
        return;
    }
    
    if (!canEditPage($section['page_id'])) {
        echo json_encode(['success' => false, 'error' => 'Permission denied']);
        return;
    }
    
    // Toggle visibility
    $newVisibility = toggleSectionVisibility($sectionId, $visibility);
    
    if ($newVisibility !== false) {
        // Log the action
        $userId = $_SESSION['admin_id'];
        logAction($userId, 'section_visibility', 'section', $sectionId, [
            'new_visibility' => $newVisibility,
            'page_id' => $section['page_id']
        ]);
        
        echo json_encode([
            'success' => true, 
            'message' => 'Visibility updated',
            'is_visible' => $newVisibility
        ]);
    } else {
        echo json_encode(['success' => false, 'error' => 'Failed to update visibility']);
    }
}

// ============================================================================
// MODULE 2: PAGE PERMISSIONS HANDLERS
// ============================================================================

/**
 * Get permissions for a page
 */
function handleGetPagePermissions() {
    $pageId = isset($_GET['page_id']) ? (int)$_GET['page_id'] : 0;
    
    if (!$pageId) {
        echo json_encode(['success' => false, 'error' => 'Invalid page ID']);
        return;
    }
    
    // Only super admin or manager can view permissions
    $role = getCurrentRole();
    if (!hasMinimumRole('manager')) {
        echo json_encode(['success' => false, 'error' => 'Permission denied']);
        return;
    }
    
    // Get all roles and their permissions
    $roles = getAllRoles();
    $permissions = [];
    
    foreach ($roles as $roleName) {
        $permissions[$roleName] = getPagePermissions($pageId, $roleName);
    }
    
    echo json_encode([
        'success' => true,
        'permissions' => $permissions
    ]);
}

/**
 * Save permission for a role
 */
function handleSavePagePermission() {
    $pageId = isset($_POST['page_id']) ? (int)$_POST['page_id'] : 0;
    $role = isset($_POST['role']) ? $_POST['role'] : '';
    $canEdit = isset($_POST['can_edit']) ? (bool)$_POST['can_edit'] : false;
    $canView = isset($_POST['can_view']) ? (bool)$_POST['can_view'] : true;
    
    if (!$pageId || empty($role)) {
        echo json_encode(['success' => false, 'error' => 'Invalid parameters']);
        return;
    }
    
    // Only super admin can modify permissions
    if (!isSuperAdmin()) {
        echo json_encode(['success' => false, 'error' => 'Only super admin can modify permissions']);
        return;
    }
    
    $result = setPagePermission($pageId, $role, $canEdit, $canView);
    
    if ($result) {
        // Log the action
        $userId = $_SESSION['admin_id'];
        logAction($userId, 'permission_change', 'page', $pageId, [
            'role' => $role,
            'can_edit' => $canEdit,
            'can_view' => $canView
        ]);
        
        echo json_encode(['success' => true, 'message' => 'Permission saved']);
    } else {
        echo json_encode(['success' => false, 'error' => 'Failed to save permission']);
    }
}

/**
 * Delete custom permission for a role
 */
function handleDeletePagePermission() {
    $pageId = isset($_POST['page_id']) ? (int)$_POST['page_id'] : 0;
    $role = isset($_POST['role']) ? $_POST['role'] : '';
    
    if (!$pageId || empty($role)) {
        echo json_encode(['success' => false, 'error' => 'Invalid parameters']);
        return;
    }
    
    // Only super admin can delete permissions
    if (!isSuperAdmin()) {
        echo json_encode(['success' => false, 'error' => 'Only super admin can delete permissions']);
        return;
    }
    
    $db = getDb();
    $stmt = $db->prepare("DELETE FROM page_permissions WHERE page_id = ? AND role = ?");
    $result = $stmt->execute([$pageId, $role]);
    
    if ($result) {
        echo json_encode(['success' => true, 'message' => 'Permission deleted']);
    } else {
        echo json_encode(['success' => false, 'error' => 'Failed to delete permission']);
    }
}

// ============================================================================
// MODULE 3: TEMPLATE SYSTEM HANDLERS
// ============================================================================

/**
 * Get list of templates
 */
function handleGetTemplates() {
    $publicOnly = isset($_GET['public_only']) && $_GET['public_only'];
    $userId = isset($_GET['user_id']) ? (int)$_GET['user_id'] : null;
    
    // Non-super admin users can only see public templates or their own
    $role = getCurrentRole();
    if (!hasMinimumRole('manager')) {
        $publicOnly = true;
        $userId = $_SESSION['admin_id'];
    }
    
    $templates = getAllTemplates($publicOnly, $userId);
    
    echo json_encode([
        'success' => true,
        'templates' => $templates
    ]);
}

/**
 * Save page as template
 */
function handleSaveTemplate() {
    $pageId = isset($_POST['page_id']) ? (int)$_POST['page_id'] : 0;
    $name = isset($_POST['name']) ? trim($_POST['name']) : '';
    $description = isset($_POST['description']) ? trim($_POST['description']) : '';
    $isPublic = isset($_POST['is_public']) && $_POST['is_public'];
    
    if (!$pageId || empty($name)) {
        echo json_encode(['success' => false, 'error' => 'Page ID and template name are required']);
        return;
    }
    
    // Check permission
    if (!canEditPage($pageId)) {
        echo json_encode(['success' => false, 'error' => 'Permission denied']);
        return;
    }
    
    // Only manager+ roles can save templates
    if (!hasMinimumRole('manager')) {
        echo json_encode(['success' => false, 'error' => 'Insufficient permissions to save templates']);
        return;
    }
    
    $templateId = createTemplateFromPage($pageId, $name, $description, null, $isPublic);
    
    if ($templateId) {
        // Log the action
        $userId = $_SESSION['admin_id'];
        logAction($userId, 'template_create', 'template', $templateId, [
            'name' => $name,
            'page_id' => $pageId
        ]);
        
        echo json_encode([
            'success' => true, 
            'message' => 'Template saved successfully',
            'template_id' => $templateId
        ]);
    } else {
        echo json_encode(['success' => false, 'error' => 'Failed to save template']);
    }
}

/**
 * Apply template to a page
 */
function handleLoadTemplate() {
    $templateId = isset($_POST['template_id']) ? (int)$_POST['template_id'] : 0;
    $pageId = isset($_POST['page_id']) ? (int)$_POST['page_id'] : 0;
    
    if (!$templateId || !$pageId) {
        echo json_encode(['success' => false, 'error' => 'Template ID and Page ID are required']);
        return;
    }
    
    // Check permission
    if (!canEditPage($pageId)) {
        echo json_encode(['success' => false, 'error' => 'Permission denied']);
        return;
    }
    
    // Only manager+ roles can apply templates
    if (!hasMinimumRole('manager')) {
        echo json_encode(['success' => false, 'error' => 'Insufficient permissions to apply templates']);
        return;
    }
    
    // Get template to verify it exists
    $template = getTemplateById($templateId);
    if (!$template) {
        echo json_encode(['success' => false, 'error' => 'Template not found']);
        return;
    }
    
    $result = applyTemplateToPage($templateId, $pageId);
    
    if ($result) {
        // Log the action
        $userId = $_SESSION['admin_id'];
        logAction($userId, 'template_apply', 'page', $pageId, [
            'template_id' => $templateId,
            'template_name' => $template['name']
        ]);
        
        echo json_encode([
            'success' => true, 
            'message' => 'Template applied successfully'
        ]);
    } else {
        echo json_encode(['success' => false, 'error' => 'Failed to apply template']);
    }
}

/**
 * Delete a template
 */
function handleDeleteTemplate() {
    $templateId = isset($_POST['template_id']) ? (int)$_POST['template_id'] : 0;
    
    if (!$templateId) {
        echo json_encode(['success' => false, 'error' => 'Invalid template ID']);
        return;
    }
    
    // Only super admin or template creator can delete
    $template = getTemplateById($templateId);
    if (!$template) {
        echo json_encode(['success' => false, 'error' => 'Template not found']);
        return;
    }
    
    $canDelete = isSuperAdmin() || ($template['created_by'] == $_SESSION['admin_id']);
    
    if (!$canDelete) {
        echo json_encode(['success' => false, 'error' => 'Permission denied']);
        return;
    }
    
    $result = deleteTemplate($templateId);
    
    if ($result) {
        // Log the action
        $userId = $_SESSION['admin_id'];
        logAction($userId, 'template_delete', 'template', $templateId, [
            'template_name' => $template['name']
        ]);
        
        echo json_encode(['success' => true, 'message' => 'Template deleted']);
    } else {
        echo json_encode(['success' => false, 'error' => 'Failed to delete template']);
    }
}

/**
 * Clone a template
 */
function handleCloneTemplate() {
    $templateId = isset($_POST['template_id']) ? (int)$_POST['template_id'] : 0;
    $newName = isset($_POST['new_name']) ? trim($_POST['new_name']) : null;
    
    if (!$templateId) {
        echo json_encode(['success' => false, 'error' => 'Invalid template ID']);
        return;
    }
    
    $newTemplateId = duplicateTemplate($templateId, $newName);
    
    if ($newTemplateId) {
        // Log the action
        $userId = $_SESSION['admin_id'];
        $template = getTemplateById($templateId);
        logAction($userId, 'template_clone', 'template', $newTemplateId, [
            'original_template_id' => $templateId,
            'original_name' => $template['name'] ?? ''
        ]);
        
        echo json_encode([
            'success' => true, 
            'message' => 'Template cloned successfully',
            'new_template_id' => $newTemplateId
        ]);
    } else {
        echo json_encode(['success' => false, 'error' => 'Failed to clone template']);
    }
}

/**
 * Get template preview data
 */
function handleGetTemplatePreview() {
    $templateId = isset($_GET['template_id']) ? (int)$_GET['template_id'] : 0;
    
    if (!$templateId) {
        echo json_encode(['success' => false, 'error' => 'Invalid template ID']);
        return;
    }
    
    $template = getTemplateById($templateId);
    if (!$template) {
        echo json_encode(['success' => false, 'error' => 'Template not found']);
        return;
    }
    
    // Check if user can view this template
    $canView = $template['is_public'] || 
              isSuperAdmin() || 
              ($template['created_by'] == $_SESSION['admin_id']) ||
              hasMinimumRole('manager');
    
    if (!$canView) {
        echo json_encode(['success' => false, 'error' => 'Permission denied']);
        return;
    }
    
    $sections = json_decode($template['sections_json'], true);
    
    echo json_encode([
        'success' => true,
        'template' => [
            'id' => $template['id'],
            'name' => $template['name'],
            'description' => $template['description'],
            'sections_count' => count($sections ?? []),
            'sections' => $sections
        ]
    ]);
}

// ============================================================================
// MODULE 4: AUDIT LOG HANDLERS
// ============================================================================

/**
 * Get audit logs with filters
 */
function handleGetAuditLogs() {
    // Only super admin can view audit logs
    if (!isSuperAdmin()) {
        echo json_encode(['success' => false, 'error' => 'Only super admin can view audit logs']);
        return;
    }
    
    $filters = [];
    
    if (isset($_GET['user_id']) && $_GET['user_id']) {
        $filters['user_id'] = (int)$_GET['user_id'];
    }
    
    if (isset($_GET['action']) && $_GET['action']) {
        $filters['action'] = $_GET['action'];
    }
    
    if (isset($_GET['target_type']) && $_GET['target_type']) {
        $filters['target_type'] = $_GET['target_type'];
    }
    
    if (isset($_GET['target_id']) && $_GET['target_id']) {
        $filters['target_id'] = (int)$_GET['target_id'];
    }
    
    if (isset($_GET['date_from']) && $_GET['date_from']) {
        $filters['date_from'] = $_GET['date_from'];
    }
    
    if (isset($_GET['date_to']) && $_GET['date_to']) {
        $filters['date_to'] = $_GET['date_to'];
    }
    
    $limit = isset($_GET['limit']) ? min((int)$_GET['limit'], 500) : 100;
    $filters['limit'] = $limit;
    
    $logs = getAuditLogs($filters);
    $actionTypes = getAuditActionTypes();
    
    echo json_encode([
        'success' => true,
        'logs' => $logs,
        'action_types' => $actionTypes
    ]);
}

/**
 * Get audit log statistics
 */
function handleGetAuditStats() {
    // Only super admin can view stats
    if (!isSuperAdmin()) {
        echo json_encode(['success' => false, 'error' => 'Permission denied']);
        return;
    }
    
    $stats = [
        'total_logs' => countAuditLogs(),
        'recent_24h' => countAuditLogs(['action' => '']), // Will count all - need specific query
        'top_actions' => [],
        'top_users' => []
    ];
    
    // Get total logs
    $stats['total_logs'] = countAuditLogs();
    
    // Get action counts
    $db = getDb();
    $stmt = $db->query("
        SELECT action, COUNT(*) as count 
        FROM audit_logs 
        GROUP BY action 
        ORDER BY count DESC 
        LIMIT 10
    ");
    $stats['top_actions'] = $stmt->fetchAll();
    
    // Get user activity counts
    $stmt = $db->query("
        SELECT a.username, COUNT(*) as count 
        FROM audit_logs l 
        JOIN admins a ON l.user_id = a.id 
        GROUP BY l.user_id 
        ORDER BY count DESC 
        LIMIT 10
    ");
    $stats['top_users'] = $stmt->fetchAll();
    
    echo json_encode([
        'success' => true,
        'stats' => $stats
    ]);
}
