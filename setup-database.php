<?php
/**
 * Database Setup Script - Run this to create the database
 */

$host = 'localhost';
$user = 'root';
$pass = 'wersdf@12345';
$dbName = 'mini_builder';

try {
    // Connect without database first
    $pdo = new PDO("mysql:host=$host", $user, $pass, [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION
    ]);
    
    // Create database
    $pdo->exec("CREATE DATABASE IF NOT EXISTS `$dbName` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci");
    echo "Database '$dbName' created successfully!<br>";
    
    // Connect to the database
    $pdo->exec("USE `$dbName`");
    
    // Drop existing tables
    $pdo->exec("DROP TABLE IF EXISTS sections");
    $pdo->exec("DROP TABLE IF EXISTS pages");
    $pdo->exec("DROP TABLE IF EXISTS admins");
    
    // Create admins table
    $pdo->exec("
        CREATE TABLE admins (
            id INT AUTO_INCREMENT PRIMARY KEY,
            username VARCHAR(100) NOT NULL UNIQUE,
            email VARCHAR(255) NOT NULL UNIQUE,
            password VARCHAR(255) NOT NULL,
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4
    ");
    echo "Admins table created!<br>";
    
    // Create pages table
    $pdo->exec("
        CREATE TABLE pages (
            id INT AUTO_INCREMENT PRIMARY KEY,
            title VARCHAR(255) NOT NULL,
            slug VARCHAR(255) NOT NULL UNIQUE,
            meta_title VARCHAR(255),
            meta_description TEXT,
            content LONGTEXT,
            status ENUM('publish', 'draft') DEFAULT 'draft',
            template VARCHAR(50) DEFAULT 'default',
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            deleted_at TIMESTAMP NULL,
            INDEX idx_slug (slug),
            INDEX idx_status (status),
            INDEX idx_deleted_at (deleted_at)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4
    ");
    echo "Pages table created!<br>";
    
    // Create sections table
    $pdo->exec("
        CREATE TABLE sections (
            id INT AUTO_INCREMENT PRIMARY KEY,
            page_id INT NOT NULL,
            section_type VARCHAR(50) NOT NULL,
            section_order INT DEFAULT 0,
            title VARCHAR(255),
            content LONGTEXT,
            settings JSON,
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            deleted_at TIMESTAMP NULL,
            FOREIGN KEY (page_id) REFERENCES pages(id) ON DELETE CASCADE,
            INDEX idx_page_id (page_id),
            INDEX idx_section_type (section_type),
            INDEX idx_deleted_at (deleted_at)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4
    ");
    echo "Sections table created!<br>";
    
    // Insert default admin user
    $hashedPassword = password_hash('admin123', PASSWORD_DEFAULT);
    $stmt = $pdo->prepare("INSERT INTO admins (username, email, password) VALUES (?, ?, ?)");
    $stmt->execute(['admin', 'admin@example.com', $hashedPassword]);
    echo "Default admin user created!<br>";
    
    // Create sample home page
    $stmt = $pdo->prepare("
        INSERT INTO pages (title, slug, meta_title, meta_description, content, status)
        VALUES (?, ?, ?, ?, ?, ?)
    ");
    $stmt->execute([
        'Home',
        'home',
        'Welcome to Mini Website Builder',
        'Build amazing websites with our easy-to-use website builder.',
        '<h2>Welcome to Mini Website Builder</h2><p>Start building your website today!</p>',
        'publish'
    ]);
    $homePageId = $pdo->lastInsertId();
    echo "Home page created!<br>";
    
    // Add sample sections
    $stmt = $pdo->prepare("
        INSERT INTO sections (page_id, section_type, section_order, title, content)
        VALUES (?, ?, ?, ?, ?)
    ");
    $stmt->execute([$homePageId, 'hero', 0, 'Build Amazing Websites', 'Create stunning websites with our easy-to-use builder. No coding required!']);
    $stmt->execute([$homePageId, 'features', 1, 'Why Choose Us', "Easy to Use\nFast and Secure\nResponsive Design\nSEO Optimized"]);
    echo "Sample sections created!<br>";
    
    echo "<br><strong>Database setup complete!</strong><br>";
    echo "<a href='admin/login.php'>Go to Admin Login</a> | <a href='index.php'>View Website</a>";
    
} catch (PDOException $e) {
    die("Error: " . $e->getMessage());
}
