<?php
/**
 * Extended CMS Features Helper Functions
 * 
 * This file contains helper functions for:
 * - Module 1: Section Manager (drag & drop, duplicate, visibility)
 * - Module 2: Page Permissions
 * - Module 3: Template System
 * - Module 4: Audit Logging
 * 
 * All functions use prepared statements for security.
 */

// ============================================================================
// MODULE 1: SECTION MANAGER FUNCTIONS
// ============================================================================

/**
 * Update section position (for drag & drop reordering)
 * 
 * @param int $sectionId Section ID
 * @param int $position New position value
 * @return bool Success status
 */
function updateSectionPosition($sectionId, $position) {
    $db = getDb();
    $stmt = $db->prepare("UPDATE sections SET position = ? WHERE id = ?");
    return $stmt->execute([$position, $sectionId]);
}

/**
 * Update multiple section positions at once
 * 
 * @param array $positions Associative array of section_id => position
 * @return bool Success status
 */
function updateMultipleSectionPositions($positions) {
    if (empty($positions)) {
        return false;
    }
    
    $db = getDb();
    
    try {
        $db->beginTransaction();
        
        foreach ($positions as $sectionId => $position) {
            $stmt = $db->prepare("UPDATE sections SET position = ? WHERE id = ?");
            $stmt->execute([$position, $sectionId]);
        }
        
        $db->commit();
        return true;
        
    } catch (PDOException $e) {
        $db->rollBack();
        error_log("Error updating section positions: " . $e->getMessage());
        return false;
    }
}

/**
 * Duplicate a section
 * 
 * @param int $sectionId Section ID to duplicate
 * @param int|null $newPageId Optional new page ID (defaults to original page)
 * @return int|false New section ID or false on failure
 */
function duplicateSection($sectionId, $newPageId = null) {
    $db = getDb();
    
    // Get original section
    $stmt = $db->prepare("SELECT * FROM sections WHERE id = ?");
    $stmt->execute([$sectionId]);
    $section = $stmt->fetch();
    
    if (!$section) {
        return false;
    }
    
    // Determine target page
    $targetPageId = $newPageId ?? $section['page_id'];
    
    // Get max position for target page
    $stmt = $db->prepare("SELECT MAX(position) as max_pos FROM sections WHERE page_id = ? AND deleted_at IS NULL");
    $stmt->execute([$targetPageId]);
    $maxPos = $stmt->fetch()['max_pos'] ?? -1;
    $newPosition = $maxPos + 1;
    
    // Insert duplicate
    $stmt = $db->prepare("
        INSERT INTO sections (page_id, section_type, section_order, position, title, content, settings, is_visible)
        VALUES (?, ?, ?, ?, ?, ?, ?, ?)
    ");
    
    $result = $stmt->execute([
        $targetPageId,
        $section['section_type'],
        $section['section_order'],
        $newPosition,
        $section['title'] . ' (Copy)',
        $section['content'],
        $section['settings'],
        $section['is_visible'] ?? 1
    ]);
    
    if ($result) {
        return $db->lastInsertId();
    }
    
    return false;
}

/**
 * Toggle section visibility
 * 
 * @param int $sectionId Section ID
 * @param bool|null $visibility Visibility state (null to toggle)
 * @return bool New visibility state or false on failure
 */
function toggleSectionVisibility($sectionId, $visibility = null) {
    $db = getDb();
    
    if ($visibility === null) {
        // Toggle current state
        $stmt = $db->prepare("SELECT is_visible FROM sections WHERE id = ?");
        $stmt->execute([$sectionId]);
        $current = $stmt->fetch()['is_visible'] ?? 1;
        $visibility = !$current;
    }
    
    $stmt = $db->prepare("UPDATE sections SET is_visible = ? WHERE id = ?");
    $stmt->execute([$visibility ? 1 : 0, $sectionId]);
    
    return $visibility;
}

/**
 * Get visible sections only (for frontend rendering)
 * 
 * @param int $pageId Page ID
 * @return array List of visible sections ordered by position
 */
function getVisibleSectionsByPageId($pageId) {
    $db = getDb();
    $stmt = $db->prepare("
        SELECT * FROM sections 
        WHERE page_id = ? AND deleted_at IS NULL AND is_visible = 1 
        ORDER BY position ASC
    ");
    $stmt->execute([$pageId]);
    return $stmt->fetchAll();
}

/**
 * Get next available position for a page
 * 
 * @param int $pageId Page ID
 * @return int Next position number
 */
function getNextSectionPosition($pageId) {
    $db = getDb();
    $stmt = $db->prepare("SELECT MAX(position) as max_pos FROM sections WHERE page_id = ? AND deleted_at IS NULL");
    $stmt->execute([$pageId]);
    $maxPos = $stmt->fetch()['max_pos'] ?? -1;
    return $maxPos + 1;
}


// ============================================================================
// MODULE 2: PAGE PERMISSIONS FUNCTIONS
// ============================================================================

/**
 * Get permissions for a specific page and role
 * 
 * @param int $pageId Page ID
 * @param string $role User role
 * @return array Permission flags
 */
function getPagePermissions($pageId, $role) {
    $db = getDb();
    
    // First check if there's a custom permission for this page/role
    $stmt = $db->prepare("
        SELECT can_edit, can_view 
        FROM page_permissions 
        WHERE page_id = ? AND role = ?
    ");
    $stmt->execute([$pageId, $role]);
    $custom = $stmt->fetch();
    
    if ($custom) {
        return [
            'can_edit' => (bool)$custom['can_edit'],
            'can_view' => (bool)$custom['can_view'],
            'is_custom' => true
        ];
    }
    
    // Return default permissions based on role
    return getDefaultRolePermissions($role);
}

/**
 * Get default permissions for a role
 * 
 * @param string $role Role name
 * @return array Default permissions
 */
function getDefaultRolePermissions($role) {
    $defaults = [
        'super_admin' => [
            'can_edit' => true,
            'can_view' => true,
            'is_custom' => false
        ],
        'manager' => [
            'can_edit' => true,
            'can_view' => true,
            'is_custom' => false
        ],
        'hr' => [
            'can_edit' => false,
            'can_view' => true,
            'is_custom' => false
        ],
        'staff' => [
            'can_edit' => false,
            'can_view' => true,
            'is_custom' => false
        ]
    ];
    
    return $defaults[$role] ?? $defaults['staff'];
}

/**
 * Set page permission for a role
 * 
 * @param int $pageId Page ID
 * @param string $role Role name
 * @param bool $canEdit Can edit permission
 * @param bool $canView Can view permission
 * @return bool Success status
 */
function setPagePermission($pageId, $role, $canEdit, $canView) {
    $db = getDb();
    
    // Check if permission exists
    $stmt = $db->prepare("SELECT id FROM page_permissions WHERE page_id = ? AND role = ?");
    $stmt->execute([$pageId, $role]);
    $exists = $stmt->fetch();
    
    if ($exists) {
        // Update existing
        $stmt = $db->prepare("
            UPDATE page_permissions 
            SET can_edit = ?, can_view = ?, updated_at = NOW() 
            WHERE page_id = ? AND role = ?
        ");
        return $stmt->execute([$canEdit ? 1 : 0, $canView ? 1 : 0, $pageId, $role]);
    } else {
        // Insert new
        $stmt = $db->prepare("
            INSERT INTO page_permissions (page_id, role, can_edit, can_view) 
            VALUES (?, ?, ?, ?)
        ");
        return $stmt->execute([$pageId, $role, $canEdit ? 1 : 0, $canView ? 1 : 0]);
    }
}

/**
 * Delete all custom permissions for a page
 * 
 * @param int $pageId Page ID
 * @return bool Success status
 */
function deletePagePermissions($pageId) {
    $db = getDb();
    $stmt = $db->prepare("DELETE FROM page_permissions WHERE page_id = ?");
    return $stmt->execute([$pageId]);
}

/**
 * Get all custom permissions for a page
 * 
 * @param int $pageId Page ID
 * @return array List of permission records
 */
function getAllPagePermissions($pageId) {
    $db = getDb();
    $stmt = $db->prepare("
        SELECT * FROM page_permissions 
        WHERE page_id = ? 
        ORDER BY role
    ");
    $stmt->execute([$pageId]);
    return $stmt->fetchAll();
}

/**
 * Require page permission (middleware function)
 * 
 * @param int $pageId Page ID
 * @param string $action Action type ('edit' or 'view')
 * @param string|null $redirectUrl URL to redirect to on failure
 * @return bool True if allowed, false otherwise
 */
function requirePagePermission($pageId, $action, $redirectUrl = null) {
    // Check if user is logged in
    if (!isset($_SESSION['admin_id'])) {
        if ($redirectUrl) {
            redirect($redirectUrl);
        }
        return false;
    }
    
    $role = $_SESSION['admin_role'] ?? 'guest';
    
    // Super admin always has full access
    if ($role === 'super_admin') {
        return true;
    }
    
    // Get permissions
    $permissions = getPagePermissions($pageId, $role);
    
    // Check the requested action
    if ($action === 'edit') {
        $allowed = $permissions['can_edit'];
    } else {
        $allowed = $permissions['can_view'];
    }
    
    if (!$allowed && $redirectUrl) {
        setFlash('danger', 'You do not have permission to ' . $action . ' this page.');
        redirect($redirectUrl);
    }
    
    return $allowed;
}

/**
 * Check if user can edit a page
 * 
 * @param int $pageId Page ID
 * @return bool True if can edit
 */
function canEditPage($pageId) {
    $role = $_SESSION['admin_role'] ?? 'guest';
    
    if ($role === 'super_admin') {
        return true;
    }
    
    $permissions = getPagePermissions($pageId, $role);
    return $permissions['can_edit'];
}

/**
 * Check if user can view a page
 * 
 * @param int $pageId Page ID
 * @return bool True if can view
 */
function canViewPage($pageId) {
    $role = $_SESSION['admin_role'] ?? 'guest';
    
    if ($role === 'super_admin') {
        return true;
    }
    
    $permissions = getPagePermissions($pageId, $role);
    return $permissions['can_view'];
}


// ============================================================================
// MODULE 3: TEMPLATE SYSTEM FUNCTIONS
// ============================================================================

/**
 * Create a new template from page sections
 * 
 * @param int $pageId Source page ID
 * @param string $name Template name
 * @param string|null $description Template description
 * @param int|null $createdBy User ID (defaults to current user)
 * @param bool $isPublic Whether template is public
 * @return int|false New template ID or false on failure
 */
function createTemplateFromPage($pageId, $name, $description = null, $createdBy = null, $isPublic = false) {
    $db = getDb();
    
    // Get all sections for the page
    $stmt = $db->prepare("
        SELECT section_type, title, content, settings, is_visible, position 
        FROM sections 
        WHERE page_id = ? AND deleted_at IS NULL 
        ORDER BY position ASC
    ");
    $stmt->execute([$pageId]);
    $sections = $stmt->fetchAll();
    
    // Convert to JSON
    $sectionsJson = json_encode($sections);
    
    // Get current user if not specified
    if ($createdBy === null && isset($_SESSION['admin_id'])) {
        $createdBy = $_SESSION['admin_id'];
    }
    
    // Insert template
    $stmt = $db->prepare("
        INSERT INTO templates (name, description, sections_json, created_by, is_public) 
        VALUES (?, ?, ?, ?, ?)
    ");
    
    $result = $stmt->execute([
        $name,
        $description ?? '',
        $sectionsJson,
        $createdBy,
        $isPublic ? 1 : 0
    ]);
    
    if ($result) {
        return $db->lastInsertId();
    }
    
    return false;
}

/**
 * Get template by ID
 * 
 * @param int $templateId Template ID
 * @return array|null Template data
 */
function getTemplateById($templateId) {
    $db = getDb();
    $stmt = $db->prepare("SELECT * FROM templates WHERE id = ?");
    $stmt->execute([$templateId]);
    return $stmt->fetch();
}

/**
 * Get all templates
 * 
 * @param bool $publicOnly Only public templates
 * @param int|null $userId Filter by creator
 * @return array List of templates
 */
function getAllTemplates($publicOnly = false, $userId = null) {
    $db = getDb();
    
    $sql = "SELECT t.*, a.username as creator_name 
            FROM templates t 
            LEFT JOIN admins a ON t.created_by = a.id";
    
    $conditions = [];
    $params = [];
    
    if ($publicOnly) {
        $conditions[] = "t.is_public = 1";
    }
    
    if ($userId !== null) {
        $conditions[] = "t.created_by = ?";
        $params[] = $userId;
    }
    
    if (!empty($conditions)) {
        $sql .= " WHERE " . implode(" AND ", $conditions);
    }
    
    $sql .= " ORDER BY t.created_at DESC";
    
    $stmt = $db->prepare($sql);
    $stmt->execute($params);
    return $stmt->fetchAll();
}

/**
 * Apply template to a page
 * 
 * @param int $templateId Template ID
 * @param int $pageId Target page ID
 * @return bool Success status
 */
function applyTemplateToPage($templateId, $pageId) {
    $db = getDb();
    
    // Get template
    $template = getTemplateById($templateId);
    if (!$template) {
        return false;
    }
    
    $sections = json_decode($template['sections_json'], true);
    if (empty($sections)) {
        return false;
    }
    
    try {
        $db->beginTransaction();
        
        // Get current max position
        $maxPos = getNextSectionPosition($pageId);
        
        // Insert each section from template
        foreach ($sections as $index => $section) {
            $stmt = $db->prepare("
                INSERT INTO sections (page_id, section_type, title, content, settings, position, is_visible) 
                VALUES (?, ?, ?, ?, ?, ?, ?)
            ");
            
            $stmt->execute([
                $pageId,
                $section['section_type'],
                $section['title'] ?? '',
                $section['content'] ?? '',
                $section['settings'] ?? null,
                $maxPos + $index,
                $section['is_visible'] ?? 1
            ]);
        }
        
        $db->commit();
        return true;
        
    } catch (PDOException $e) {
        $db->rollBack();
        error_log("Error applying template: " . $e->getMessage());
        return false;
    }
}

/**
 * Update template
 * 
 * @param int $templateId Template ID
 * @param array $data Template data to update
 * @return bool Success status
 */
function updateTemplate($templateId, $data) {
    $db = getDb();
    
    $allowedFields = ['name', 'description', 'sections_json', 'thumbnail', 'is_public'];
    $updates = [];
    $params = [];
    
    foreach ($allowedFields as $field) {
        if (isset($data[$field])) {
            $updates[] = "$field = ?";
            $params[] = $data[$field];
        }
    }
    
    if (empty($updates)) {
        return false;
    }
    
    $params[] = $templateId;
    
    $sql = "UPDATE templates SET " . implode(", ", $updates) . " WHERE id = ?";
    $stmt = $db->prepare($sql);
    
    return $stmt->execute($params);
}

/**
 * Delete template
 * 
 * @param int $templateId Template ID
 * @return bool Success status
 */
function deleteTemplate($templateId) {
    $db = getDb();
    $stmt = $db->prepare("DELETE FROM templates WHERE id = ?");
    return $stmt->execute([$templateId]);
}

/**
 * Clone/Duplicate a template
 * 
 * @param int $templateId Template ID to clone
 * @param string|null $newName New name (defaults to "Copy of [original]")
 * @return int|false New template ID or false on failure
 */
function duplicateTemplate($templateId, $newName = null) {
    $db = getDb();
    
    $template = getTemplateById($templateId);
    if (!$template) {
        return false;
    }
    
    $name = $newName ?? 'Copy of ' . $template['name'];
    
    $stmt = $db->prepare("
        INSERT INTO templates (name, description, sections_json, thumbnail, created_by, is_public) 
        VALUES (?, ?, ?, ?, ?, ?)
    ");
    
    $result = $stmt->execute([
        $name,
        $template['description'] ?? '',
        $template['sections_json'],
        $template['thumbnail'] ?? null,
        $_SESSION['admin_id'] ?? null,
        0  // Cloned templates are private by default
    ]);
    
    if ($result) {
        return $db->lastInsertId();
    }
    
    return false;
}


// ============================================================================
// MODULE 4: AUDIT LOGGING FUNCTIONS
// ============================================================================

/**
 * Log an action to the audit trail
 * 
 * @param int|null $userId User ID (optional for system actions)
 * @param string $action Action performed (e.g., 'page_edit', 'section_delete')
 * @param string $targetType Type of target (page, section, user, template)
 * @param int|null $targetId ID of the target
 * @param array|null $details Additional details as associative array
 * @return bool Success status
 */
function logAction($userId, $action, $targetType, $targetId = null, $details = null) {
    $db = getDb();
    
    // Get user ID from session if not provided
    if ($userId === null && isset($_SESSION['admin_id'])) {
        $userId = $_SESSION['admin_id'];
    }
    
    // Get IP address
    $ipAddress = $_SERVER['REMOTE_ADDR'] ?? '0.0.0.0';
    
    // Get user agent
    $userAgent = $_SERVER['HTTP_USER_AGENT'] ?? '';
    
    // Serialize details
    $detailsJson = $details ? json_encode($details) : null;
    
    $stmt = $db->prepare("
        INSERT INTO audit_logs (user_id, action, target_type, target_id, details, ip_address, user_agent) 
        VALUES (?, ?, ?, ?, ?, ?, ?)
    ");
    
    return $stmt->execute([
        $userId,
        $action,
        $targetType,
        $targetId,
        $detailsJson,
        $ipAddress,
        $userAgent
    ]);
}

/**
 * Get audit logs with optional filters
 * 
 * @param array $filters Filter options (user_id, action, target_type, target_id, date_from, date_to, limit)
 * @return array List of audit log entries
 */
function getAuditLogs($filters = []) {
    $db = getDb();
    
    $sql = "
        SELECT l.*, a.username 
        FROM audit_logs l 
        LEFT JOIN admins a ON l.user_id = a.id
        WHERE 1=1
    ";
    
    $params = [];
    
    if (!empty($filters['user_id'])) {
        $sql .= " AND l.user_id = ?";
        $params[] = $filters['user_id'];
    }
    
    if (!empty($filters['action'])) {
        $sql .= " AND l.action = ?";
        $params[] = $filters['action'];
    }
    
    if (!empty($filters['target_type'])) {
        $sql .= " AND l.target_type = ?";
        $params[] = $filters['target_type'];
    }
    
    if (!empty($filters['target_id'])) {
        $sql .= " AND l.target_id = ?";
        $params[] = $filters['target_id'];
    }
    
    if (!empty($filters['date_from'])) {
        $sql .= " AND l.created_at >= ?";
        $params[] = $filters['date_from'];
    }
    
    if (!empty($filters['date_to'])) {
        $sql .= " AND l.created_at <= ?";
        $params[] = $filters['date_to'];
    }
    
    $sql .= " ORDER BY l.created_at DESC";
    
    if (!empty($filters['limit'])) {
        $sql .= " LIMIT " . (int)$filters['limit'];
    } else {
        $sql .= " LIMIT 100";  // Default limit
    }
    
    $stmt = $db->prepare($sql);
    $stmt->execute($params);
    return $stmt->fetchAll();
}

/**
 * Get audit logs for a specific user
 * 
 * @param int $userId User ID
 * @param int $limit Maximum number of entries
 * @return array List of audit log entries
 */
function getUserAuditLogs($userId, $limit = 50) {
    return getAuditLogs(['user_id' => $userId, 'limit' => $limit]);
}

/**
 * Get audit logs for a specific target
 * 
 * @param string $targetType Target type
 * @param int $targetId Target ID
 * @return array List of audit log entries
 */
function getTargetAuditLogs($targetType, $targetId) {
    return getAuditLogs([
        'target_type' => $targetType,
        'target_id' => $targetId
    ]);
}

/**
 * Count audit logs with filters
 * 
 * @param array $filters Filter options
 * @return int Number of matching logs
 */
function countAuditLogs($filters = []) {
    $db = getDb();
    
    $sql = "SELECT COUNT(*) as count FROM audit_logs WHERE 1=1";
    $params = [];
    
    if (!empty($filters['user_id'])) {
        $sql .= " AND user_id = ?";
        $params[] = $filters['user_id'];
    }
    
    if (!empty($filters['action'])) {
        $sql .= " AND action = ?";
        $params[] = $filters['action'];
    }
    
    if (!empty($filters['target_type'])) {
        $sql .= " AND target_type = ?";
        $params[] = $filters['target_type'];
    }
    
    $stmt = $db->prepare($sql);
    $stmt->execute($params);
    return (int)$stmt->fetch()['count'];
}

/**
 * Get available action types for filtering
 * 
 * @return array List of unique action types
 */
function getAuditActionTypes() {
    $db = getDb();
    $stmt = $db->query("SELECT DISTINCT action FROM audit_logs ORDER BY action");
    return $stmt->fetchAll(PDO::FETCH_COLUMN);
}

/**
 * Delete old audit logs (for cleanup)
 * 
 * @param int $daysToKeep Number of days to retain
 * @return int Number of deleted records
 */
function cleanupAuditLogs($daysToKeep = 365) {
    $db = getDb();
    
    $stmt = $db->prepare("
        DELETE FROM audit_logs 
        WHERE created_at < DATE_SUB(NOW(), INTERVAL ? DAY)
    ");
    
    $stmt->execute([$daysToKeep]);
    
    return $stmt->rowCount();
}

/**
 * Get action display label
 * 
 * @param string $action Action name
 * @return string Human-readable label
 */
function getAuditActionLabel($action) {
    $labels = [
        'page_create' => 'Page Created',
        'page_edit' => 'Page Edited',
        'page_delete' => 'Page Deleted',
        'page_restore' => 'Page Restored',
        'section_create' => 'Section Created',
        'section_edit' => 'Section Edited',
        'section_delete' => 'Section Deleted',
        'section_reorder' => 'Section Reordered',
        'section_duplicate' => 'Section Duplicated',
        'section_visibility' => 'Section Visibility Changed',
        'template_create' => 'Template Created',
        'template_edit' => 'Template Edited',
        'template_delete' => 'Template Deleted',
        'template_apply' => 'Template Applied',
        'template_clone' => 'Template Cloned',
        'permission_change' => 'Permission Changed',
        'role_change' => 'Role Changed',
        'user_login' => 'User Login',
        'user_logout' => 'User Logout',
        'settings_change' => 'Settings Changed'
    ];
    
    return $labels[$action] ?? ucwords(str_replace('_', ' ', $action));
}
