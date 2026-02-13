# User Access Manager - Integration Guide

This document provides step-by-step instructions for integrating the User Access Manager feature into your Mini Builder admin panel.

## Overview

The User Access Manager is a role-based access control extension that allows super_admin users to:
- View all admin users and their roles
- Change user roles (super_admin, manager, hr, staff)
- See real-time statistics about user roles
- Manage permissions without modifying existing code

## Files Created

| File | Purpose |
|------|---------|
| `admin/user_access.php` | Main page showing user list and role management interface |
| `admin/update_role.php` | API endpoint for handling role update AJAX requests |
| `admin/includes/header.php` | Modified to add sidebar link (only visible to super_admin) |

## Prerequisites

Before integration, ensure your database has the role column:

1. If you haven't run the role migration yet:
   - Navigate to `admin/migrate-roles.php` in your browser
   - This will add the `role` column to the `admins` table
   - Create demo users with different roles

2. The migration creates these roles:
   - `super_admin` - Full access (default for 'admin' user)
   - `manager` - Manager role
   - `hr` - Human Resources role
   - `staff` - Staff role

## Quick Integration (5 Minutes)

### Step 1: Database Setup (If not already done)

If your `admins` table doesn't have a `role` column, run the migration:

```bash
# Navigate to the migration script in your browser
http://localhost/mini_builder/admin/migrate-roles.php
```

Or execute this SQL directly:

```sql
ALTER TABLE admins ADD COLUMN role ENUM('super_admin', 'manager', 'hr', 'staff') NOT NULL DEFAULT 'staff' AFTER password;

-- Set existing admin to super_admin
UPDATE admins SET role = 'super_admin' WHERE username = 'admin';
```

### Step 2: Files Are Already Created

The following files have been created automatically:
- ✅ `admin/user_access.php` - User Access Manager page
- ✅ `admin/update_role.php` - Role update API endpoint
- ✅ `admin/includes/header.php` - Sidebar link added

### Step 3: Test the Feature

1. Log in as `admin` (super_admin role)
2. Look for "User Access Manager" in the sidebar (under Sections)
3. Click to open the User Access Manager page
4. Try changing a user's role
5. Verify the change is reflected immediately

## Security Features

### Server-Side Validation

The `update_role.php` endpoint implements multiple security checks:

1. **Authentication Check**: Verifies user is logged in
2. **Role Verification**: Checks database (not just session) that user is super_admin
3. **Input Validation**: Validates user ID and role values
4. **Self-Protection**: Prevents changing your own role
5. **Super Admin Protection**: Ensures at least one super_admin always exists

### Access Control

- **Page Access**: `user_access.php` checks `$dbRole === 'super_admin'` from database
- **API Access**: `update_role.php` verifies server-side that requester is super_admin
- **URL Protection**: Even if someone guesses the URL, backend blocks access

## Role Hierarchy

```
super_admin (Level 4) - Full access
manager (Level 3)     - Content management
hr (Level 2)          - View access
staff (Level 1)       - Limited access
```

## Database Schema (If Needed)

The `admins` table should have this structure:

```sql
CREATE TABLE admins (
    id INT AUTO_INCREMENT PRIMARY KEY,
    username VARCHAR(100) NOT NULL UNIQUE,
    email VARCHAR(255) NOT NULL UNIQUE,
    password VARCHAR(255) NOT NULL,
    role ENUM('super_admin', 'manager', 'hr', 'staff') NOT NULL DEFAULT 'staff',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
```

## Testing Checklist

- [ ] Login as admin (super_admin)
- [ ] See "User Access Manager" in sidebar
- [ ] View all users with roles
- [ ] Change a user's role
- [ ] See success message
- [ ] Verify role changed in database
- [ ] Try changing own role (should fail)
- [ ] Try changing last super_admin (should fail)
- [ ] Logout and login as manager
- [ ] Verify sidebar link is hidden
- [ ] Try accessing URL directly (should redirect)

## API Documentation

### Update Role Endpoint

**URL:** `admin/update_role.php`

**Method:** POST

**Parameters:**
| Parameter | Type | Required | Description |
|-----------|------|----------|-------------|
| user_id | integer | Yes | ID of user to modify |
| role | string | Yes | New role ('super_admin', 'manager', 'hr', 'staff') |

**Response (Success):**
```json
{
    "success": true,
    "message": "Role updated successfully!",
    "new_role": "manager",
    "new_role_display": "Manager"
}
```

**Response (Error):**
```json
{
    "success": false,
    "error": "Error message here"
}
```

## Customization

### Changing Available Roles

Edit `admin/update_role.php` and modify the `isValidRole()` function:

```php
function isValidRole($role) {
    $validRoles = ['super_admin', 'manager', 'hr', 'staff'];
    // Add custom roles here
    // $validRoles[] = 'custom_role';
    return in_array($role, $validRoles, true);
}
```

### Adding Custom Role Display Names

Edit `includes/permissions.php` and modify `getRoleDisplayName()`:

```php
function getRoleDisplayName($role) {
    $displayNames = [
        'super_admin' => 'Super Admin',
        'manager' => 'Manager',
        'hr' => 'Human Resources',
        'staff' => 'Staff Member'
        // Add custom role display names
        // 'custom_role' => 'Custom Role Display Name',
    ];
    return $displayNames[$role] ?? ucfirst(str_replace('_', ' ', $role));
}
```

### Styling Changes

Edit the `<style>` section in `admin/user_access.php` to customize:
- Page header colors
- Badge colors
- Table styling
- Alert message styles

## Troubleshooting

### "Access Denied" message
- Ensure you're logged in as a super_admin user
- Check the `role` column in your `admins` table

### Changes not saving
- Check PHP error logs
- Verify database connection in `database/connection.php`
- Ensure `admins.role` column exists

### Sidebar link not visible
- Clear browser cache
- Logout and login again
- Verify session contains correct role

### Database errors
- Run migration: `admin/migrate-roles.php`
- Or manually add role column using SQL above

## Rollback Instructions

To remove the User Access Manager feature:

1. Delete `admin/user_access.php`
2. Delete `admin/update_role.php`
3. Revert `admin/includes/header.php` to original state

The database changes (role column) are harmless and can remain if you want to use roles elsewhere.

## Support

If you encounter issues:
1. Check PHP error logs
2. Verify database connection
3. Ensure all files are properly uploaded
4. Clear browser cache and cookies

---

**Note:** This feature is designed as a plug-in style extension. It does not modify existing core functionality and can be easily added or removed without affecting other features.
