# Extended CMS Features - Integration Guide

This document provides comprehensive integration instructions for the extended CMS features including Drag & Drop Section Manager, Page-Level Permissions, Template System, and Audit Logging.

## Table of Contents

1. [Installation & Setup](#installation--setup)
2. [Module 1: Drag & Drop Section Manager](#module-1-drag--drop-section-manager)
3. [Module 2: Page-Level Permissions](#module-2-page-level-permissions)
4. [Module 3: Template System](#module-3-template-system)
5. [Module 4: Audit Log System](#module-4-audit-log-system)
6. [Security Considerations](#security-considerations)
7. [API Reference](#api-reference)
8. [Troubleshooting](#troubleshooting)

---

## Installation & Setup

### 1. Run the Database Migration

Execute the migration script to create the new tables and columns:

```bash
# Via PHP CLI
php database/migrations/2024_02_01_extended_features.php

# Or via browser
# Navigate to: http://your-domain/mini_builder/database/migrations/2024_02_01_extended_features.php
```

### 2. Include Required Files

Add the following to your existing admin pages:

```php
// At the top of admin pages
require_once __DIR__ . '/../includes/module_helpers.php';

// For frontend pages that need visibility control
require_once __DIR__ . '/../includes/module_helpers.php';
```

### 3. Include CSS and JavaScript

Add to your admin template `<head>`:

```html
<link rel="stylesheet" href="/mini_builder/assets/css/extended-features.css">
<script src="/mini_builder/assets/js/extended-features.js"></script>
```

---

## Module 1: Drag & Drop Section Manager

### Features

- **Section Reordering**: Drag and drop sections to reorder
- **Duplicate Section**: Clone sections with one click
- **Toggle Visibility**: Show/hide sections without deleting
- **Position Tracking**: Database-based position management

### Database Changes

```sql
ALTER TABLE sections ADD COLUMN position INT DEFAULT 0;
ALTER TABLE sections ADD COLUMN is_visible BOOLEAN DEFAULT 1;
```

### Frontend Integration

The section manager is automatically integrated into `admin/page-edit.php`. Sections become draggable with the following UI elements:

- Drag handle on each section
- Duplicate button (copy icon)
- Visibility toggle (eye icon)
- Section number indicators

### Backend Functions

```php
// Update single section position
updateSectionPosition($sectionId, $position);

// Update multiple positions (for drag & drop)
updateMultipleSectionPositions([$sectionId => $position, ...]);

// Duplicate a section
duplicateSection($sectionId, $newPageId = null);

// Toggle visibility
toggleSectionVisibility($sectionId, $visibility = null);

// Get visible sections only (for frontend)
getVisibleSectionsByPageId($pageId);
```

### Frontend Rendering (Updated)

For frontend pages, use the visibility filter:

```php
<?php
// Instead of getSectionsByPageId(), use:
$sections = getVisibleSectionsByPageId($pageId);

foreach ($sections as $section) {
    renderSection($section);
}
?>
```

---

## Module 2: Page-Level Permissions

### Features

- Granular permissions per page
- Role-based access control
- Override default role permissions
- Super admin bypass

### Database Structure

```sql
CREATE TABLE page_permissions (
    id INT AUTO_INCREMENT PRIMARY KEY,
    page_id INT NOT NULL,
    role VARCHAR(50) NOT NULL,
    can_edit BOOLEAN DEFAULT 0,
    can_view BOOLEAN DEFAULT 1,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (page_id) REFERENCES pages(id) ON DELETE CASCADE,
    UNIQUE KEY unique_page_role (page_id, role)
);
```

### Default Permissions

| Role | Default Edit | Default View |
|------|-------------|--------------|
| Super Admin | ✓ | ✓ |
| Manager | ✓ | ✓ |
| HR | ✗ | ✓ |
| Staff | ✗ | ✓ |

### Usage Examples

#### Basic Permission Check

```php
<?php
require_once __DIR__ . '/../includes/module_helpers.php';

$pageId = (int)$_GET['id'];

// Check if user can view
if (!canViewPage($pageId)) {
    setFlash('danger', 'Access denied');
    redirect('dashboard.php');
}

// Check if user can edit
if (canEditPage($pageId)) {
    // Show edit controls
}
?>
```

#### Require Permission (Middleware)

```php
<?php
// Redirects if unauthorized
requirePagePermission($pageId, 'edit', 'dashboard.php');
requirePagePermission($pageId, 'view', 'dashboard.php');
?>
```

#### Set Custom Permissions

```php
<?php
// Grant edit access to HR for specific page
setPagePermission($pageId, 'hr', true, true);

// Remove custom permission (reverts to default)
$db = getDb();
$stmt = $db->prepare("DELETE FROM page_permissions WHERE page_id = ? AND role = ?");
$stmt->execute([$pageId, 'hr']);
?>
```

### UI Integration

The permissions modal is integrated into `admin/page-edit.php`. Access via:

1. Click "Permissions" button in page editor
2. Super admin sees role matrix
3. Checkboxes to enable/disable edit/view per role

---

## Module 3: Template System

### Features

- Save page as reusable template
- Apply templates to new pages
- Clone and rename templates
- Public/private template visibility

### Database Structure

```sql
CREATE TABLE templates (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(255) NOT NULL,
    description TEXT,
    sections_json LONGTEXT NOT NULL,
    thumbnail VARCHAR(500),
    created_by INT,
    is_public BOOLEAN DEFAULT 0,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (created_by) REFERENCES admins(id) ON DELETE SET NULL
);
```

### Functions

```php
<?php
// Create template from page
$templateId = createTemplateFromPage(
    $pageId, 
    $name = 'Home Page Template',
    $description = 'Standard home page layout',
    $createdBy = null,  // Uses current user
    $isPublic = false
);

// Apply template to page
applyTemplateToPage($templateId, $targetPageId);

// Get all templates
$templates = getAllTemplates($publicOnly = false, $userId = null);

// Clone template
duplicateTemplate($templateId, $newName = null);

// Delete template
deleteTemplate($templateId);
?>
```

### Template Library Page

Access the template management at: `admin/templates.php`

**Features:**
- Grid view of all templates
- Preview sections
- Clone/Delete actions
- Filter by public/private

### Save as Template Button

The "Save as Template" button is automatically added to `admin/page-edit.php` for users with Manager+ role.

---

## Module 4: Audit Log System

### Features

- Complete activity tracking
- Filter by user, action, date range
- IP address and user agent logging
- Super admin only access

### Database Structure

```sql
CREATE TABLE audit_logs (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT,
    action VARCHAR(100) NOT NULL,
    target_type VARCHAR(50) NOT NULL,
    target_id INT,
    details JSON,
    ip_address VARCHAR(45),
    user_agent TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES admins(id) ON DELETE SET NULL
);
```

### Logging Actions

```php
<?php
// Basic logging
logAction(
    $userId = $_SESSION['admin_id'],
    $action = 'page_edit',
    $targetType = 'page',
    $targetId = 5,
    $details = ['title' => 'Home Page']
);

// Log without user (system action)
logAction(
    $userId = null,
    $action = 'page_create',
    $targetType = 'page',
    $targetId = 10
);
?>
```

### Supported Action Types

| Action | Description |
|--------|-------------|
| `page_create` | New page created |
| `page_edit` | Page updated |
| `page_delete` | Page deleted |
| `section_create` | Section added |
| `section_edit` | Section modified |
| `section_delete` | Section removed |
| `section_reorder` | Sections reordered |
| `section_duplicate` | Section cloned |
| `section_visibility` | Visibility changed |
| `template_create` | Template saved |
| `template_apply` | Template loaded |
| `template_delete` | Template removed |
| `permission_change` | Page permissions modified |

### Audit Log Viewer

Access at: `admin/audit-logs.php`

**Features:**
- Filter by user
- Filter by action type
- Filter by target type
- Date range filtering
- Details popup for JSON data

---

## Security Considerations

### 1. Authentication

All AJAX endpoints verify session authentication:

```php
if (!isset($_SESSION['admin_id'])) {
    echo json_encode(['success' => false, 'error' => 'Unauthorized']);
    exit;
}
```

### 2. CSRF Protection

All POST requests validate CSRF tokens:

```php
if (!validateCsrfToken($_POST['csrf_token'] ?? '')) {
    echo json_encode(['success' => false, 'error' => 'Invalid CSRF token']);
    exit;
}
```

### 3. Role Verification

Each feature enforces role-based access:

```php
// Only super admin can view audit logs
requireRole(['super_admin']);

// Templates require manager+
requireRole(['super_admin', 'manager']);
```

### 4. Permission Checks

Page-specific actions verify user permissions:

```php
// Check before allowing edits
if (!canEditPage($pageId)) {
    echo json_encode(['success' => false, 'error' => 'Permission denied']);
    exit;
}
```

### 5. Input Validation

All inputs are sanitized:

```php
// Sanitize text inputs
$name = sanitize($_POST['name'] ?? '');

// Validate numeric IDs
$pageId = isset($_POST['page_id']) ? (int)$_POST['page_id'] : 0;

// Use prepared statements
$stmt = $db->prepare("SELECT * FROM pages WHERE id = ?");
$stmt->execute([$pageId]);
```

---

## API Reference

### AJAX Endpoints

| Endpoint | Action | Required Role | Description |
|----------|--------|---------------|-------------|
| `ajax-extended.php` | `reorder_sections` | Page edit permission | Update section order |
| `ajax-extended.php` | `duplicate_section` | Page edit permission | Clone a section |
| `ajax-extended.php` | `toggle_section_visibility` | Page edit permission | Show/hide section |
| `ajax-extended.php` | `get_page_permissions` | Manager+ | Load permissions matrix |
| `ajax-extended.php` | `save_page_permission` | Super Admin | Save role permissions |
| `ajax-extended.php` | `get_templates` | Any logged in | List templates |
| `ajax-extended.php` | `save_template` | Manager+ | Create template |
| `ajax-extended.php` | `load_template` | Manager+ | Apply template |
| `ajax-extended.php` | `delete_template` | Creator or Super Admin | Remove template |
| `ajax-extended.php` | `get_audit_logs` | Super Admin | View audit trail |

### Helper Functions

| Function | Description | Returns |
|----------|-------------|---------|
| `updateSectionPosition()` | Update single section order | bool |
| `updateMultipleSectionPositions()` | Batch update positions | bool |
| `duplicateSection()` | Clone section | int\|false |
| `toggleSectionVisibility()` | Toggle section visibility | bool |
| `getVisibleSectionsByPageId()` | Get visible sections | array |
| `getPagePermissions()` | Get page permissions | array |
| `setPagePermission()` | Set role permission | bool |
| `requirePagePermission()` | Enforce permission | bool |
| `canEditPage()` | Check edit access | bool |
| `canViewPage()` | Check view access | bool |
| `createTemplateFromPage()` | Save page as template | int\|false |
| `applyTemplateToPage()` | Apply template | bool |
| `duplicateTemplate()` | Clone template | int\|false |
| `logAction()` | Create audit entry | bool |
| `getAuditLogs()` | Fetch audit records | array |
| `getAuditActionLabel()` | Get human-readable action | string |

---

## Troubleshooting

### Common Issues

#### 1. Sections Not Saving Order

**Problem**: Drag & drop reordering doesn't persist after page refresh.

**Solution**: Check that the `position` column exists in your database:

```sql
SELECT position FROM sections LIMIT 1;
```

If null, run the migration again.

#### 2. Permissions Not Working

**Problem**: Users with correct roles still get "Access Denied".

**Solution**: Verify session role is set correctly:

```php
<?php
// Debug session
print_r($_SESSION);
```

Ensure the role column exists in the `admins` table and is populated.

#### 3. Templates Not Applying

**Problem**: Template sections don't appear on page.

**Solution**: Check template sections JSON is valid:

```php
<?php
$template = getTemplateById($templateId);
$sections = json_decode($template['sections_json'], true);
print_r($sections);
```

#### 4. Audit Logs Not Recording

**Problem**: Actions aren't appearing in audit log.

**Solution**: Verify `logAction()` is being called with correct parameters:

```php
<?php
// Add debug logging
error_log("Logging action: " . $action);
$result = logAction(...);
error_log("Log result: " . ($result ? 'success' : 'failed'));
```

#### 5. AJAX Requests Failing

**Problem**: JavaScript shows "Unauthorized" error.

**Solution**: Ensure session is started on AJAX endpoints:

```php
<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
```

---

## File Structure

```
mini_builder/
├── database/
│   ├── connection.php
│   ├── schema.sql
│   └── migrations/
│       └── 2024_02_01_extended_features.php
├── includes/
│   ├── auth.php
│   ├── functions.php
│   ├── permissions.php
│   └── module_helpers.php          # NEW: Extended feature helpers
├── admin/
│   ├── ajax.php
│   ├── ajax-extended.php           # NEW: AJAX handlers
│   ├── page-edit.php               # UPDATED: Integrated features
│   ├── templates.php               # NEW: Template library
│   ├── audit-logs.php              # NEW: Audit log viewer
│   └── includes/
│       └── header.php              # UPDATED: Added nav links
├── assets/
│   ├── css/
│   │   ├── admin.css
│   │   └── extended-features.css   # NEW: Feature styles
│   └── js/
│       ├── admin.js
│       └── extended-features.js    # NEW: Feature scripts
└── EXTENDED_FEATURES.md            # This documentation
```

---

## Migration from Existing System

### Step 1: Backup Database

```bash
mysqldump -u username -p database_name > backup.sql
```

### Step 2: Run Migration

```bash
php database/migrations/2024_02_01_extended_features.php
```

### Step 3: Update Existing Pages

Add to your admin pages where needed:

```php
// Include module helpers
require_once __DIR__ . '/../includes/module_helpers.php';
```

### Step 4: Test Each Module

1. **Section Manager**: Edit a page, reorder sections
2. **Permissions**: Set custom permissions, test access
3. **Templates**: Save a page as template, apply to new page
4. **Audit Logs**: View activity in admin panel

---

## Support

For issues or questions:
1. Check the troubleshooting section above
2. Review server error logs
3. Enable debug mode in `config.php`
4. Test with minimal configuration

---

## Changelog

**Version 1.0** (2024-02-01)
- Initial release of extended features
- Drag & Drop Section Manager
- Page-Level Permissions
- Template System
- Audit Log System
