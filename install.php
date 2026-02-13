<?php
/**
 * Database Installation Script
 */

require_once __DIR__ . '/database/connection.php';

$message = '';
$success = false;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        $db = getDb();
        
        // Drop existing tables
        $db->exec("DROP TABLE IF EXISTS sections");
        $db->exec("DROP TABLE IF EXISTS pages");
        $db->exec("DROP TABLE IF EXISTS admins");
        
        // Create admins table
        $db->exec("
            CREATE TABLE admins (
                id INT AUTO_INCREMENT PRIMARY KEY,
                username VARCHAR(100) NOT NULL UNIQUE,
                email VARCHAR(255) NOT NULL UNIQUE,
                password VARCHAR(255) NOT NULL,
                created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
                updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4
        ");
        
        // Create pages table
        $db->exec("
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
        
        // Create sections table
        $db->exec("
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
        
        // Insert default admin user (password: admin123)
        $hashedPassword = password_hash('admin123', PASSWORD_DEFAULT);
        $stmt = $db->prepare("INSERT INTO admins (username, email, password) VALUES (?, ?, ?)");
        $stmt->execute(['admin', 'admin@example.com', $hashedPassword]);
        
        // Create a sample home page
        $stmt = $db->prepare("
            INSERT INTO pages (title, slug, meta_title, meta_description, content, status)
            VALUES (?, ?, ?, ?, ?, ?)
        ");
        $stmt->execute([
            'Home',
            'home',
            'Welcome to ' . SITE_NAME,
            'Build amazing websites with our mini website builder.',
            '<h2>Welcome to ' . SITE_NAME . '</h2><p>Start building your website today!</p>',
            'publish'
        ]);
        
        $homePageId = $db->lastInsertId();
        
        // Add sample sections
        $stmt = $db->prepare("
            INSERT INTO sections (page_id, section_type, section_order, title, content)
            VALUES (?, ?, ?, ?, ?)
        ");
        $stmt->execute([$homePageId, 'hero', 0, 'Build Amazing Websites', 'Create stunning websites with our easy-to-use builder. No coding required!']);
        $stmt->execute([$homePageId, 'features', 1, 'Why Choose Us', "Easy to Use\nFast and Secure\nResponsive Design\nSEO Optimized"]);
        
        $success = true;
        $message = 'Database installed successfully!';
    } catch (PDOException $e) {
        $message = 'Error: ' . $e->getMessage();
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Install - <?php echo SITE_NAME; ?></title>
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body {
            font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, sans-serif;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 20px;
        }
        .install-card {
            background: #fff;
            border-radius: 10px;
            box-shadow: 0 10px 40px rgba(0,0,0,0.2);
            padding: 40px;
            max-width: 500px;
            width: 100%;
        }
        h1 { text-align: center; margin-bottom: 20px; color: #333; }
        p { margin-bottom: 20px; color: #666; }
        .alert {
            padding: 15px;
            border-radius: 5px;
            margin-bottom: 20px;
        }
        .alert-success {
            background: #d4edda;
            color: #155724;
            border: 1px solid #c3e6cb;
        }
        .alert-danger {
            background: #f8d7da;
            color: #721c24;
            border: 1px solid #f5c6cb;
        }
        .btn {
            display: inline-block;
            padding: 12px 30px;
            background: #4a6cf7;
            color: #fff;
            border: none;
            border-radius: 5px;
            font-size: 16px;
            cursor: pointer;
            width: 100%;
            transition: background 0.2s;
        }
        .btn:hover { background: #3b5bdb; }
        .info {
            background: #f8f9fa;
            padding: 15px;
            border-radius: 5px;
            margin-bottom: 20px;
        }
        .info strong { color: #333; }
    </style>
</head>
<body>
    <div class="install-card">
        <h1><?php echo SITE_NAME; ?></h1>
        
        <?php if ($message): ?>
            <div class="alert <?php echo $success ? 'alert-success' : 'alert-danger'; ?>">
                <?php echo htmlspecialchars($message); ?>
            </div>
        <?php endif; ?>
        
        <?php if (!$success): ?>
            <p>Welcome to the Mini Website Builder installation. Click the button below to set up your database.</p>
            
            <div class="info">
                <p><strong>Default Admin Credentials:</strong></p>
                <p>Username: admin<br>Password: admin123</p>
            </div>
            
            <form method="POST">
                <button type="submit" class="btn">Install Database</button>
            </form>
        <?php else: ?>
            <p>Database has been installed successfully!</p>
            <div class="info">
                <p><strong>Next Steps:</strong></p>
                <ol style="margin-left: 20px;">
                    <li>Login to admin panel: <a href="admin/login.php">Admin Login</a></li>
                    <li>Create new pages and sections</li>
                    <li>Customize your website</li>
                </ol>
            </div>
            <a href="admin/login.php" class="btn" style="text-align:center; text-decoration:none; display:block;">Go to Admin Login</a>
        <?php endif; ?>
    </div>
</body>
</html>
