<?php
/**
 * Migration: Add site_logo column to settings table
 * Run this script once to add the logo column to existing databases
 */

require_once __DIR__ . '/../includes/auth.php';

$auth->requireAuth();

$db = getDb();

// Check if column already exists
$stmt = $db->query("SHOW COLUMNS FROM settings LIKE 'site_logo'");
$exists = $stmt->fetch();

if ($exists) {
    echo "The site_logo column already exists. No migration needed.\n";
} else {
    // Add the column
    $sql = "ALTER TABLE settings ADD COLUMN site_logo VARCHAR(500) AFTER site_status";
    if ($db->query($sql)) {
        echo "Successfully added site_logo column to settings table.\n";
        
        // Create uploads directory if it doesn't exist
        $uploadDir = __DIR__ . '/../uploads/';
        if (!is_dir($uploadDir)) {
            mkdir($uploadDir, 0755, true);
            echo "Created uploads directory.\n";
        }
    } else {
        echo "Failed to add site_logo column.\n";
    }
}

echo "Migration complete.\n";
