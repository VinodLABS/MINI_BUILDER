<?php
/**
 * Demo Users Setup Script
 * 
 * This script creates demo users with different roles for testing RBAC.
 * Run this script once to populate your database with test users.
 * 
 * Demo Credentials (password: demo123 for all):
 * - super_admin: admin / admin@example.com
 * - manager: manager / manager@example.com
 * - hr: hr / hr@example.com
 * - staff: staff / staff@example.com
 * 
 * IMPORTANT: Run this script ONCE and then DELETE or RENAME it.
 */

require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/functions.php';

$pageTitle = 'Setup Demo Users';

// Check if already run
$db = getDb();
$stmt = $db->prepare("SELECT COUNT(*) as count FROM admins WHERE username = 'manager'");
$stmt->execute();
$result = $stmt->fetch();

if ($result['count'] > 0) {
    $message = 'Demo users already exist! No changes made.';
    $alreadyExists = true;
} else {
    $alreadyExists = false;
}

// Demo password hash (for 'demo123')
$demoPasswordHash = '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi';

$created = [];

if (!$alreadyExists && $_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['create_users'])) {
    if (!validateCsrfToken($_POST['csrf_token'] ?? '')) {
        setFlash('danger', 'Invalid CSRF token');
    } else {
        try {
            $db->beginTransaction();
            
            // Create manager
            $stmt = $db->prepare("
                INSERT INTO admins (username, email, password, role) 
                VALUES ('manager', 'manager@example.com', ?, 'manager')
            ");
            $stmt->execute([$demoPasswordHash]);
            $created[] = 'Manager (manager / demo123)';
            
            // Create HR
            $stmt = $db->prepare("
                INSERT INTO admins (username, email, password, role) 
                VALUES ('hr', 'hr@example.com', ?, 'hr')
            ");
            $stmt->execute([$demoPasswordHash]);
            $created[] = 'HR (hr / demo123)';
            
            // Create Staff
            $stmt = $db->prepare("
                INSERT INTO admins (username, email, password, role) 
                VALUES ('staff', 'staff@example.com', ?, 'staff')
            ");
            $stmt->execute([$demoPasswordHash]);
            $created[] = 'Staff (staff / demo123)';
            
            // Update existing admin to super_admin if not already set
            $stmt = $db->prepare("UPDATE admins SET role = 'super_admin' WHERE username = 'admin'");
            $stmt->execute();
            
            $db->commit();
            
            setFlash('success', 'Demo users created successfully!');
        } catch (Exception $e) {
            $db->rollBack();
            setFlash('danger', 'Error creating users: ' . $e->getMessage());
        }
    }
}

$csrfToken = generateCsrfToken();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo $pageTitle; ?> - <?php echo SITE_NAME; ?></title>
    <link rel="stylesheet" href="../assets/css/admin.css">
</head>
<body>
    <div class="setup-container">
        <div class="setup-card">
            <div class="setup-header">
                <h1><?php echo SITE_NAME; ?></h1>
                <p>Demo Users Setup</p>
            </div>
            
            <?php displayFlash(); ?>
            
            <?php if ($alreadyExists && empty($created)): ?>
                <div class="alert alert-warning">
                    <i class="fas fa-exclamation-triangle"></i>
                    <?php echo $message; ?>
                </div>
                
                <h3>Existing Users:</h3>
                <table class="data-table">
                    <thead>
                        <tr>
                            <th>Username</th>
                            <th>Email</th>
                            <th>Role</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php
                        $stmt = $db->query("SELECT username, email, role FROM admins ORDER BY id");
                        while ($user = $stmt->fetch()):
                        ?>
                        <tr>
                            <td><?php echo escape($user['username']); ?></td>
                            <td><?php echo escape($user['email']); ?></td>
                            <td>
                                <span class="badge badge-<?php echo $user['role']; ?>">
                                    <?php echo escape(ucfirst(str_replace('_', ' ', $user['role']))); ?>
                                </span>
                            </td>
                        </tr>
                        <?php endwhile; ?>
                    </tbody>
                </table>
            <?php elseif (!empty($created)): ?>
                <div class="alert alert-success">
                    <i class="fas fa-check-circle"></i>
                    Demo users created successfully!
                </div>
                
                <h3>Created Users:</h3>
                <ul class="user-list">
                    <?php foreach ($created as $user): ?>
                    <li><?php echo escape($user); ?></li>
                    <?php endforeach; ?>
                </ul>
                
                <div class="alert alert-info">
                    <strong>Default password for all users:</strong> demo123
                </div>
                
                <div class="btn-group">
                    <a href="login.php" class="btn btn-primary">Go to Login</a>
                    <a href="dashboard.php" class="btn btn-secondary">Go to Dashboard</a>
                </div>
            <?php else: ?>
                <div class="alert alert-info">
                    <i class="fas fa-info-circle"></i>
                    This script will create demo users with different roles for testing.
                </div>
                
                <h3>Users to be created:</h3>
                <table class="data-table">
                    <thead>
                        <tr>
                            <th>Username</th>
                            <th>Email</th>
                            <th>Role</th>
                            <th>Password</th>
                        </tr>
                    </thead>
                    <tbody>
                        <tr>
                            <td>admin</td>
                            <td>admin@example.com</td>
                            <td><span class="badge badge-super_admin">Super Admin</span></td>
                            <td>admin123</td>
                        </tr>
                        <tr>
                            <td>manager</td>
                            <td>manager@example.com</td>
                            <td><span class="badge badge-manager">Manager</span></td>
                            <td>demo123</td>
                        </tr>
                        <tr>
                            <td>hr</td>
                            <td>hr@example.com</td>
                            <td><span class="badge badge-hr">HR</span></td>
                            <td>demo123</td>
                        </tr>
                        <tr>
                            <td>staff</td>
                            <td>staff@example.com</td>
                            <td><span class="badge badge-staff">Staff</span></td>
                            <td>demo123</td>
                        </tr>
                    </tbody>
                </table>
                
                <form method="POST">
                    <input type="hidden" name="csrf_token" value="<?php echo $csrfToken; ?>">
                    <input type="hidden" name="create_users" value="1">
                    <button type="submit" class="btn btn-primary btn-block">
                        <i class="fas fa-users"></i> Create Demo Users
                    </button>
                </form>
                
                <p class="text-center" style="margin-top: 16px;">
                    <small>Password for admin remains: admin123</small><br>
                    <small>Password for new users: demo123</small>
                </p>
            <?php endif; ?>
            
            <div class="setup-footer">
                <p><small>After setup, delete this file for security.</small></p>
            </div>
        </div>
    </div>
    
    <style>
        .setup-container {
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            padding: 20px;
        }
        
        .setup-card {
            background: white;
            border-radius: 12px;
            padding: 40px;
            width: 100%;
            max-width: 600px;
            box-shadow: 0 20px 60px rgba(0, 0, 0, 0.3);
        }
        
        .setup-header {
            text-align: center;
            margin-bottom: 30px;
        }
        
        .setup-header h1 {
            font-size: 28px;
            margin-bottom: 8px;
            color: var(--primary);
        }
        
        .setup-header p {
            color: var(--text-muted);
            margin: 0;
        }
        
        .setup-footer {
            text-align: center;
            margin-top: 30px;
            padding-top: 20px;
            border-top: 1px solid var(--border);
            color: var(--text-muted);
        }
        
        .alert {
            padding: 12px 16px;
            border-radius: 8px;
            margin-bottom: 20px;
            display: flex;
            align-items: center;
            gap: 10px;
        }
        
        .alert-success {
            background: #d4edda;
            color: #155724;
            border: 1px solid #c3e6cb;
        }
        
        .alert-warning {
            background: #fff3cd;
            color: #856404;
            border: 1px solid #ffeeba;
        }
        
        .alert-info {
            background: #d1ecf1;
            color: #0c5460;
            border: 1px solid #bee5eb;
        }
        
        .data-table {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 20px;
        }
        
        .data-table th,
        .data-table td {
            padding: 10px;
            text-align: left;
            border-bottom: 1px solid var(--border);
        }
        
        .data-table th {
            background: var(--bg-secondary);
            font-weight: 600;
        }
        
        .user-list {
            list-style: none;
            padding: 0;
            margin: 0 0 20px;
        }
        
        .user-list li {
            padding: 10px;
            background: var(--bg-secondary);
            border-radius: 6px;
            margin-bottom: 8px;
        }
        
        .btn-group {
            display: flex;
            gap: 10px;
            margin-top: 20px;
        }
        
        .text-center {
            text-align: center;
        }
    </style>
</body>
</html>
