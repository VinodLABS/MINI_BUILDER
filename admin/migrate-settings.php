<?php
/**
 * Settings Table Migration
 * Run this script to create/fix the settings table
 */

// Include required files
require_once __DIR__ . '/../database/connection.php';
require_once __DIR__ . '/../includes/functions.php';

$pageTitle = 'Database Migration';

// Check authentication
session_start();
if (!isset($_SESSION['user_id']) && !isset($_SESSION['admin_id'])) {
    die('Unauthorized. Please login as admin first.');
}

$db = getDb();
$message = '';
$success = false;

// Check if settings table exists
$stmt = $db->query("SHOW TABLES LIKE 'settings'");
$tableExists = $stmt->fetch();

if (!$tableExists) {
    // Create settings table
    $sql = "
    CREATE TABLE settings (
        id INT AUTO_INCREMENT PRIMARY KEY,
        site_name VARCHAR(255) NOT NULL DEFAULT 'Mini Builder',
        site_tagline VARCHAR(255),
        site_url VARCHAR(255),
        admin_email VARCHAR(255),
        site_status ENUM('live', 'maintenance') DEFAULT 'live',
        site_logo VARCHAR(500),
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4
    ";
    
    if ($db->query($sql)) {
        // Insert default settings
        $stmt = $db->prepare("INSERT INTO settings (site_name, site_tagline, site_status) VALUES (?, ?, ?)");
        $stmt->execute(['Mini Builder', 'Your website builder', 'live']);
        
        $message = 'Settings table created successfully!';
        $success = true;
    } else {
        $message = 'Failed to create settings table.';
    }
} else {
    // Check if site_name column exists
    try {
        $stmt = $db->query("SELECT site_name FROM settings LIMIT 1");
        $message = 'Settings table already exists and is properly configured.';
        $success = true;
    } catch (PDOException $e) {
        // Column missing, need to add it
        $sql = "ALTER TABLE settings 
                ADD COLUMN site_name VARCHAR(255) NOT NULL DEFAULT 'Mini Builder' AFTER id,
                ADD COLUMN site_tagline VARCHAR(255) AFTER site_name,
                ADD COLUMN site_url VARCHAR(255) AFTER site_tagline,
                ADD COLUMN admin_email VARCHAR(255) AFTER site_url,
                ADD COLUMN site_status ENUM('live', 'maintenance') DEFAULT 'live' AFTER admin_email,
                ADD COLUMN site_logo VARCHAR(500) AFTER site_status,
                ADD COLUMN created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
                ADD COLUMN updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP";
        
        if ($db->query($sql)) {
            $message = 'Settings table updated with missing columns!';
            $success = true;
        } else {
            $message = 'Failed to update settings table: ' . $e->getMessage();
        }
    }
}

?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo $pageTitle; ?></title>
    <link rel="stylesheet" href="/mini_builder/assets/css/admin.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <style>
        body {
            display: flex;
            align-items: center;
            justify-content: center;
            min-height: 100vh;
            margin: 0;
            background: var(--bg-secondary);
        }
        .migration-box {
            background: var(--bg-primary);
            padding: 40px;
            border-radius: var(--radius-lg);
            box-shadow: var(--shadow-lg);
            max-width: 500px;
            width: 100%;
        }
        .migration-box h1 {
            margin-bottom: 20px;
            color: var(--text-primary);
        }
        .migration-box p {
            margin-bottom: 20px;
            color: var(--text-secondary);
        }
        .status {
            padding: 16px;
            border-radius: var(--radius-md);
            margin-bottom: 20px;
        }
        .status.success {
            background: #d1fae5;
            color: #065f46;
        }
        .status.error {
            background: #fee2e2;
            color: #991b1b;
        }
        .btn {
            display: inline-flex;
            align-items: center;
            gap: 8px;
            padding: 12px 24px;
            border-radius: var(--radius-md);
            font-weight: 500;
            cursor: pointer;
            border: none;
            transition: all var(--transition-fast);
        }
        .btn-primary {
            background: var(--primary-color);
            color: white;
        }
        .btn-primary:hover {
            background: var(--primary-hover);
        }
    </style>
</head>
<body>
    <div class="migration-box">
        <h1><i class="fas fa-database"></i> Database Migration</h1>
        
        <?php if ($message): ?>
            <div class="status <?php echo $success ? 'success' : 'error'; ?>">
                <?php echo htmlspecialchars($message); ?>
            </div>
        <?php endif; ?>
        
        <p>This script will ensure the settings table has all required columns including site_logo for logo uploads.</p>
        
        <a href="settings.php" class="btn btn-primary">
            <i class="fas fa-arrow-left"></i>
            Go to Settings
        </a>
    </div>
</body>
</html>
