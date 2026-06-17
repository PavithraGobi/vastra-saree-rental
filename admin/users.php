<?php
require_once '../config/db.php';
require_once '../includes/auth.php';
require_once '../includes/csrf.php';
requireAdmin();

// Update user role
if (isset($_POST['update_role'])) {
    csrfVerify(); // dies with 403 if token missing/invalid

    $user_id = (int)$_POST['user_id'];
    $role = $_POST['role'];

    // Only allow known roles — never trust raw POST value into an UPDATE
    $allowedRoles = ['user', 'admin'];
    if (!in_array($role, $allowedRoles, true)) {
        header('Location: users.php?error=invalid_role');
        exit;
    }

    $stmt = $pdo->prepare("UPDATE users SET role = ? WHERE id = ?");
    $stmt->execute([$role, $user_id]);
    header('Location: users.php?updated=1');
    exit;
}

// Delete user — CSRF-protected via token in the query string
if (isset($_GET['delete'])) {
    csrfVerifyGet(); // dies with 403 if token missing/invalid

    $user_id = (int)$_GET['delete'];
    
    // Don't allow admin to delete themselves
    if ($user_id != $_SESSION['user_id']) {
        $pdo->prepare("DELETE FROM users WHERE id = ?")->execute([$user_id]);
    }
    header('Location: users.php?deleted=1');
    exit;
}

// Get all users
$stmt = $pdo->query("SELECT * FROM users ORDER BY created_at DESC");
$users = $stmt->fetchAll();

$totalUsers = count($users);
$adminCount = $pdo->query("SELECT COUNT(*) FROM users WHERE role = 'admin'")->fetchColumn();
$customerCount = $pdo->query("SELECT COUNT(*) FROM users WHERE role = 'user'")->fetchColumn();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Users - VASTRA Admin</title>
    <link rel="icon" type="image/svg+xml" href="/vastra/assets/favicon.svg">
    <link href="https://fonts.googleapis.com/css2?family=Playfair+Display:ital,wght@0,400;0,500;0,600;0,700;1,400&family=DM+Sans:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="/vastra/css/style.css">
    <style>
        .stats-grid {
            display: grid;
            grid-template-columns: repeat(3, 1fr);
            gap: 20px;
            margin-bottom: 30px;
        }
        .stat-card {
            background: white;
            border: 1px solid #E8DCCC;
            border-radius: 12px;
            padding: 20px;
            text-align: center;
        }
        .stat-number {
            font-size: 32px;
            font-weight: bold;
            color: #6B1F2A;
        }
        .stat-label {
            font-size: 14px;
            color: #7A5C4A;
            margin-top: 5px;
        }
        .role-badge {
            display: inline-block;
            padding: 4px 12px;
            border-radius: 50px;
            font-size: 11px;
            font-weight: 600;
        }
        .role-admin {
            background: #6B1F2A;
            color: white;
        }
        .role-user {
            background: #E8F5E9;
            color: #2E7D32;
        }
        .user-avatar {
            width: 40px;
            height: 40px;
            background: #6B1F2A;
            color: white;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            font-weight: bold;
            font-size: 18px;
        }
        .btn-sm {
            padding: 4px 10px;
            border-radius: 6px;
            text-decoration: none;
            font-size: 11px;
            display: inline-block;
        }
        .btn-edit {
            background: #FDF9F5;
            border: 1px solid #E8DCCC;
            color: #4A3728;
        }
        .btn-delete {
            background: #FFEBEE;
            color: #C62828;
            border: none;
            cursor: pointer;
        }
        .role-select {
            padding: 4px 8px;
            border-radius: 6px;
            border: 1px solid #E8DCCC;
            background: white;
            font-size: 12px;
        }
    </style>
</head>
<body>

<?php include '../includes/navbar.php'; ?>

<div class="admin-layout">
    <aside class="admin-sidebar">
        <a href="/vastra/admin/dashboard.php">📊 Dashboard</a>
        <a href="/vastra/admin/contact-messages.php">✉️ Messages</a>
        <a href="/vastra/admin/manage-products.php">🥻 Sarees</a>
        <a href="/vastra/admin/add-product.php">➕ Add Saree</a>
        <a href="/vastra/admin/orders.php">📦 Orders</a>
        <a href="/vastra/admin/users.php" class="active">👥 Users</a>
            <a href="/vastra/admin/calendar-view.php">📅 Calendar</a>
        <a href="/vastra/admin/return-management.php">🔄 Returns</a>
        <a href="/vastra/admin/rental-reports.php">📋 Reports</a>
        <a href="/vastra/admin/coupons.php">🎟️ Coupons</a>
        <a href="/vastra/index.php">🏠 View Site</a>
    </aside>

    <main class="admin-content">
        <h1 class="admin-title">👥 User Management</h1>

        <?php if (isset($_GET['updated'])): ?>
            <div class="alert-success">✅ User role updated successfully.</div>
        <?php endif; ?>
        
        <?php if (isset($_GET['deleted'])): ?>
            <div class="alert-success">✅ User deleted successfully.</div>
        <?php endif; ?>

        <!-- Stats -->
        <div class="stats-grid">
            <div class="stat-card">
                <div class="stat-number"><?= $totalUsers ?></div>
                <div class="stat-label">Total Users</div>
            </div>
            <div class="stat-card">
                <div class="stat-number"><?= $customerCount ?></div>
                <div class="stat-label">Customers</div>
            </div>
            <div class="stat-card">
                <div class="stat-number"><?= $adminCount ?></div>
                <div class="stat-label">Admins</div>
            </div>
        </div>

        <!-- Users Table -->
        <div class="admin-card">
            <div class="admin-table-wrap">
                <table class="admin-table">
                    <thead>
                        <tr>
                            <th>ID</th>
                            <th>User</th>
                            <th>Email</th>
                            <th>Phone</th>
                            <th>Role</th>
                            <th>Joined</th>
                            <th>Action</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (empty($users)): ?>
                            <tr>
                                <td colspan="7" style="text-align:center; padding:60px;">
                                    👥 No users found.
                                </td>
                            </tr>
                        <?php else: ?>
                            <?php foreach ($users as $user): ?>
                                <tr>
                                    <td>#<?= $user['id'] ?></td>
                                    <td>
                                        <div style="display:flex; align-items:center; gap:10px;">
                                            <div class="user-avatar">
                                                <?= strtoupper(substr($user['name'], 0, 1)) ?>
                                            </div>
                                            <div>
                                                <div style="font-weight:600;"><?= htmlspecialchars($user['name']) ?></div>
                                                <div style="font-size:11px; color:#999;">ID: <?= $user['id'] ?></div>
                                            </div>
                                        </div>
                                    </td>
                                    <td><?= htmlspecialchars($user['email']) ?></td>
                                    <td><?= htmlspecialchars($user['phone'] ?? '-') ?></td>
                                    <td>
                                        <span class="role-badge role-<?= $user['role'] ?>">
                                            <?= ucfirst($user['role']) ?>
                                        </span>
                                    </td>
                                    <td><?= date('d M Y', strtotime($user['created_at'])) ?></td>
                                    <td>
                                        <form method="POST" style="display:flex; gap:5px; align-items:center;">
                                            <?php csrfField(); ?>
                                            <input type="hidden" name="user_id" value="<?= $user['id'] ?>">
                                            <select name="role" class="role-select">
                                                <option value="user" <?= $user['role'] == 'user' ? 'selected' : '' ?>>User</option>
                                                <option value="admin" <?= $user['role'] == 'admin' ? 'selected' : '' ?>>Admin</option>
                                            </select>
                                            <button type="submit" name="update_role" class="btn-sm btn-edit">Update</button>
                                        </form>
                                        <?php if ($user['id'] != $_SESSION['user_id']): ?>
                                            <a href="?delete=<?= $user['id'] ?>&<?= csrfTokenQS() ?>" class="btn-sm btn-delete" onclick="return confirm('Delete this user?')">Delete</a>
                                        <?php endif; ?>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </main>
</div>

</body>
</html>