<?php
/**
 * Fix Demo Passwords Script
 * 
 * This script regenerates the demo users with correct password hash for "demo123"
 * Run this if demo users were created with wrong password
 */

error_reporting(E_ALL);
ini_set('display_errors', 1);

require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/functions.php';

$pageTitle = 'Fix Demo Passwords';

$db = getDb();

// Generate correct hash for "demo123"
$demoPasswordHash = password_hash('demo123', PASSWORD_DEFAULT);

$successMessages = [];
$errorMessages = [];

try {
    $db->beginTransaction();
    
    // Update or create manager
    $stmt = $db->prepare("SELECT id FROM admins WHERE username = 'manager'");
    $stmt->execute();
    $manager = $stmt->fetch();
    
    if ($manager) {
        $stmt = $db->prepare("UPDATE admins SET password = ?, role = 'manager' WHERE username = 'manager'");
        $stmt->execute([$demoPasswordHash]);
        $successMessages[] = 'Manager password updated';
    } else {
        $stmt = $db->prepare("INSERT INTO admins (username, email, password, role) VALUES ('manager', 'manager@example.com', ?, 'manager')");
        $stmt->execute([$demoPasswordHash]);
        $successMessages[] = 'Manager created';
    }
    
    // Update or create HR
    $stmt = $db->prepare("SELECT id FROM admins WHERE username = 'hr'");
    $stmt->execute();
    $hr = $stmt->fetch();
    
    if ($hr) {
        $stmt = $db->prepare("UPDATE admins SET password = ?, role = 'hr' WHERE username = 'hr'");
        $stmt->execute([$demoPasswordHash]);
        $successMessages[] = 'HR password updated';
    } else {
        $stmt = $db->prepare("INSERT INTO admins (username, email, password, role) VALUES ('hr', 'hr@example.com', ?, 'hr')");
        $stmt->execute([$demoPasswordHash]);
        $successMessages[] = 'HR created';
    }
    
    // Update or create Staff
    $stmt = $db->prepare("SELECT id FROM admins WHERE username = 'staff'");
    $stmt->execute();
    $staff = $stmt->fetch();
    
    if ($staff) {
        $stmt = $db->prepare("UPDATE admins SET password = ?, role = 'staff' WHERE username = 'staff'");
        $stmt->execute([$demoPasswordHash]);
        $successMessages[] = 'Staff password updated';
    } else {
        $stmt = $db->prepare("INSERT INTO admins (username, email, password, role) VALUES ('staff', 'staff@example.com', ?, 'staff')");
        $stmt->execute([$demoPasswordHash]);
        $successMessages[] = 'Staff created';
    }
    
    $db->commit();
    
} catch (Exception $e) {
    $db->rollBack();
    $errorMessages[] = $e->getMessage();
}

// Get current users
$stmt = $db->query("SELECT id, username, email, role FROM admins ORDER BY id");
$users = $stmt->fetchAll();

?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo $pageTitle; ?> - <?php echo SITE_NAME; ?></title>
    <link rel="stylesheet" href="../assets/css/admin.css">
    <style>
        .migration-container {
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            padding: 20px;
        }
        
        .migration-card {
            background: white;
            border-radius: 12px;
            padding: 40px;
            width: 100%;
            max-width: 700px;
            box-shadow: 0 20px 60px rgba(0, 0, 0, 0.3);
        }
        
        .migration-header {
            text-align: center;
            margin-bottom: 30px;
        }
        
        .migration-header h1 {
            font-size: 24px;
            margin-bottom: 8px;
            color: var(--primary);
        }
        
        .alert {
            padding: 15px;
            border-radius: 8px;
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
        
        .data-table {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 20px;
        }
        
        .data-table th,
        .data-table td {
            padding: 12px;
            text-align: left;
            border-bottom: 1px solid var(--border);
        }
        
        .data-table th {
            background: var(--bg-secondary);
            font-weight: 600;
        }
        
        .btn-group {
            display: flex;
            gap: 10px;
            margin-top: 20px;
        }
        
        .badge-super_admin { background: #dc3545; color: white; }
        .badge-manager { background: #fd7e14; color: white; }
        .badge-hr { background: #6f42c1; color: white; }
        .badge-staff { background: #6c757d; color: white; }
    </style>
</head>
<body>
    <div class="migration-container">
        <div class="migration-card">
            <div class="migration-header">
                <h1><?php echo SITE_NAME; ?></h1>
                <p>Fix Demo Passwords</p>
            </div>
            
            <?php if (empty($errorMessages)): ?>
                <div class="alert alert-success">
                    <strong><i class="fas fa-check-circle"></i> Success!</strong>
                    <p>Demo users have been updated with correct password "demo123"</p>
                </div>
                
                <h3>Current Admin Users:</h3>
                <table class="data-table">
                    <thead>
                        <tr>
                            <th>ID</th>
                            <th>Username</th>
                            <th>Email</th>
                            <th>Role</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($users as $user): ?>
                        <tr>
                            <td><?php echo $user['id']; ?></td>
                            <td><?php echo escape($user['username']); ?></td>
                            <td><?php echo escape($user['email']); ?></td>
                            <td>
                                <span class="badge badge-<?php echo $user['role']; ?>">
                                    <?php echo ucfirst(str_replace('_', ' ', $user['role'])); ?>
                                </span>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
                
                <div class="alert alert-info">
                    <strong>You can now login with:</strong><br>
                    admin / admin123 (super_admin)<br>
                    manager / demo123<br>
                    hr / demo123<br>
                    staff / demo123
                </div>
                
                <div class="btn-group">
                    <a href="login.php" class="btn btn-primary">Go to Login</a>
                    <a href="dashboard.php" class="btn btn-secondary">Go to Dashboard</a>
                </div>
            <?php else: ?>
                <div class="alert alert-danger">
                    <strong>Error!</strong>
                    <?php foreach ($errorMessages as $error): ?>
                        <p><?php echo escape($error); ?></p>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
            
            <p style="margin-top: 30px; text-align: center; color: var(--text-muted);">
                <small>Delete this file after running.</small>
            </p>
        </div>
    </div>
</body>
</html>
