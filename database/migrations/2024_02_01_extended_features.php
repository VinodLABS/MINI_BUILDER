<?php
/**
 * Database Migration for Extended CMS Features
 * Version-safe migration without transactions
 */

require_once dirname(__DIR__) . '/database/connection.php';

function columnExists($db, $table, $column) {
    try {
        $stmt = $db->query("SHOW COLUMNS FROM `$table` LIKE '$column'");
        return $stmt->rowCount() > 0;
    } catch (PDOException $e) {
        return false;
    }
}

function tableExists($db, $table) {
    try {
        $stmt = $db->query("SHOW TABLES LIKE '$table'");
        return $stmt->rowCount() > 0;
    } catch (PDOException $e) {
        return false;
    }
}

function runMigration() {
    $db = getDb();
    $errors = [];
    
    /*
    ========================
    MODULE 1 — sections table
    ========================
    */
    
    // Add position column
    if (!columnExists($db, 'sections', 'position')) {
        try {
            $db->exec("ALTER TABLE sections ADD COLUMN position INT DEFAULT 0");
            echo "Added 'position' column to sections table\n";
        } catch (PDOException $e) {
            $errors[] = "position column: " . $e->getMessage();
        }
    } else {
        echo "position column already exists\n";
    }
    
    // Add is_visible column
    if (!columnExists($db, 'sections', 'is_visible')) {
        try {
            $db->exec("ALTER TABLE sections ADD COLUMN is_visible TINYINT(1) DEFAULT 1");
            echo "Added 'is_visible' column to sections table\n";
        } catch (PDOException $e) {
            $errors[] = "is_visible column: " . $e->getMessage();
        }
    } else {
        echo "is_visible column already exists\n";
    }
    
    // Sync position with section_order if section_order exists
    if (columnExists($db, 'sections', 'section_order')) {
        try {
            $db->exec("UPDATE sections SET position = section_order WHERE position IS NULL OR position = 0");
            echo "Synced position values\n";
        } catch (PDOException $e) {
            $errors[] = "sync position: " . $e->getMessage();
        }
    }
    
    /*
    ========================
    MODULE 2 — page permissions
    ========================
    */
    
    if (!tableExists($db, 'page_permissions')) {
        try {
            $db->exec("
                CREATE TABLE page_permissions (
                    id INT AUTO_INCREMENT PRIMARY KEY,
                    page_id INT NOT NULL,
                    role VARCHAR(50) NOT NULL,
                    can_edit TINYINT(1) DEFAULT 0,
                    can_view TINYINT(1) DEFAULT 1,
                    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
                    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
                    UNIQUE KEY unique_page_role (page_id, role),
                    INDEX idx_page_id (page_id),
                    INDEX idx_role (role)
                ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4
            ");
            echo "Created page_permissions table\n";
        } catch (PDOException $e) {
            $errors[] = "page_permissions table: " . $e->getMessage();
        }
    } else {
        echo "page_permissions table already exists\n";
    }
    
    /*
    ========================
    MODULE 3 — templates
    ========================
    */
    
    if (!tableExists($db, 'templates')) {
        try {
            $db->exec("
                CREATE TABLE templates (
                    id INT AUTO_INCREMENT PRIMARY KEY,
                    name VARCHAR(255) NOT NULL,
                    description TEXT,
                    sections_json LONGTEXT NOT NULL,
                    thumbnail VARCHAR(500),
                    created_by INT NULL,
                    is_public TINYINT(1) DEFAULT 0,
                    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
                    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
                    INDEX idx_created_by (created_by),
                    INDEX idx_name (name)
                ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4
            ");
            echo "Created templates table\n";
        } catch (PDOException $e) {
            $errors[] = "templates table: " . $e->getMessage();
        }
    } else {
        echo "templates table already exists\n";
    }
    
    /*
    ========================
    MODULE 4 — audit logs
    ========================
    */
    
    if (!tableExists($db, 'audit_logs')) {
        try {
            $db->exec("
                CREATE TABLE audit_logs (
                    id INT AUTO_INCREMENT PRIMARY KEY,
                    user_id INT NULL,
                    action VARCHAR(100) NOT NULL,
                    target_type VARCHAR(50) NOT NULL,
                    target_id INT,
                    details LONGTEXT,
                    ip_address VARCHAR(45),
                    user_agent TEXT,
                    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
                    INDEX idx_user_id (user_id),
                    INDEX idx_action (action),
                    INDEX idx_target (target_type, target_id),
                    INDEX idx_created_at (created_at)
                ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4
            ");
            echo "Created audit_logs table\n";
        } catch (PDOException $e) {
            $errors[] = "audit_logs table: " . $e->getMessage();
        }
    } else {
        echo "audit_logs table already exists\n";
    }
    
    // Return result
    if (empty($errors)) {
        return ['success' => true, 'message' => 'Migration completed successfully'];
    } else {
        return ['success' => false, 'message' => 'Migration completed with errors: ' . implode('; ', $errors)];
    }
}

// Run migration if executed directly
if (php_sapi_name() === 'cli' || basename($_SERVER['SCRIPT_FILENAME'] ?? '') === basename(__FILE__)) {
    $result = runMigration();
    echo $result['message'] . PHP_EOL;
    exit($result['success'] ? 0 : 1);
}
