<?php
/**
 * Role Migration Script
 * Run this to add the role column to the admins table
 * Access via: http://localhost/mini_builder/admin/migrate-roles.php
 */

// Include database connection
require_once __DIR__ . '/../database/connection.php';
require_once __DIR__ . '/../includes/functions.php';

$db = getDb();

$message = '';
$success = false;

try {
    // Check if role column already exists
    $stmt = $db->query("SHOW COLUMNS FROM admins LIKE 'role'");
    $roleExists = $stmt->fetch();

    if ($roleExists) {
        $message = 'Role column already exists. Migration not needed.';
    } else {
        // Add role column to admins table
        $db->exec("ALTER TABLE admins ADD COLUMN role ENUM('super_admin', 'manager', 'hr', 'staff') NOT NULL DEFAULT 'staff' AFTER password");
        
        // Create index for faster role lookups
        $db->exec("CREATE INDEX idx_role ON admins(role)");
        
        // Update existing admin to super_admin
        $stmt = $db->prepare("UPDATE admins SET role = 'super_admin' WHERE id = 1");
        $stmt->execute();
        
        // Insert demo users
        $passwordHash = '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi';
        
        $stmt = $db->prepare("INSERT INTO admins (username, email, password, role) VALUES (?, ?, ?, ?)");
        $stmt->execute(['manager', 'manager@example.com', $passwordHash, 'manager']);
        $stmt->execute(['hr', 'hr@example.com', $passwordHash, 'hr']);
        $stmt->execute(['staff', 'staff@example.com', $passwordHash, 'staff']);
        
        $message = 'Migration completed successfully!';
        $success = true;
    }

    // Verify
    $stmt = $db->query("SELECT id, username, role FROM admins");
    $users = $stmt->fetchAll();

} catch (PDOException $e) {
    $message = 'Error: ' . $e->getMessage();
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Role Migration</title>
    <style>
        body { font-family: Arial, sans-serif; padding: 40px; background: #f5f5f5; }
        .container { max-width: 600px; margin: 0 auto; background: white; padding: 30px; border-radius: 8px; box-shadow: 0 2px 10px rgba(0,0,0,0.1); }
        h1 { color: #333; }
        .message { padding: 15px; border-radius: 5px; margin: 20px 0; }
        .success { background: #d4edda; color: #155724; border: 1px solid #c3e6cb; }
        .error { background: #f8d7da; color: #721c24; border: 1px solid #f5c6cb; }
        .info { background: #d1ecf1; color: #0c5460; border: 1px solid #bee5eb; }
        table { width: 100%; border-collapse: collapse; margin-top: 20px; }
        th, td { padding: 10px; border: 1px solid #ddd; text-align: left; }
        th { background: #f8f9fa; }
        .btn { display: inline-block; padding: 10px 20px; background: #007bff; color: white; text-decoration: none; border-radius: 5px; margin-top: 20px; }
        .btn:hover { background: #0056b3; }
    </style>
</head>
<body>
    <div class="container">
        <h1><i class="fas fa-database"></i> Role Migration</h1>
        
        <?php if ($message): ?>
            <div class="message <?php echo $success ? 'success' : 'info'; ?>">
                <?php echo $message; ?>
            </div>
        <?php endif; ?>
        
        <?php if (isset($users) && $users): ?>
            <h3>Users after migration:</h3>
            <table>
                <thead>
                    <tr>
                        <th>ID</th>
                        <th>Username</th>
                        <th>Role</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($users as $user): ?>
                        <tr>
                            <td><?php echo $user['id']; ?></td>
                            <td><?php echo sanitize($user['username']); ?></td>
                            <td><span class="badge badge-<?php echo $user['role']; ?>"><?php echo ucfirst(str_replace('_', ' ', $user['role'])); ?></span></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        <?php endif; ?>
        
        <a href="dashboard.php" class="btn">Go to Dashboard</a>
    </div>
</body>
</html>
