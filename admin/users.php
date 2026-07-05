<?php
require_once '../config/db.php';
require_once '../config/app.php';
require_once '../includes/auth.php';
require_once '../includes/csrf.php';
requireAdmin();
$admin_active = 'users';

// Update user role
if (isset($_POST['update_role'])) {
    csrfVerify();

    $user_id = (int)$_POST['user_id'];
    $role = $_POST['role'] ?? '';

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

// Delete user
if (isset($_GET['delete'])) {
    csrfVerifyGet();

    $user_id = (int)$_GET['delete'];

    if ($user_id != $_SESSION['user_id']) {
        $adminCheck = $pdo->prepare("SELECT role FROM users WHERE id = ?");
        $adminCheck->execute([$user_id]);
        $target = $adminCheck->fetch();
        if ($target && $target['role'] === 'admin') {
            $adminCount = (int)$pdo->query("SELECT COUNT(*) FROM users WHERE role = 'admin'")->fetchColumn();
            if ($adminCount <= 1) {
                header('Location: users.php?error=last_admin');
                exit;
            }
        }
        $pdo->prepare("DELETE FROM users WHERE id = ?")->execute([$user_id]);
    }
    header('Location: users.php?deleted=1');
    exit;
}

// Get all users with pagination
$page    = max(1, (int)($_GET['page'] ?? 1));
$perPage = 25;
$offset  = ($page - 1) * $perPage;

$totalUsers = (int)$pdo->query("SELECT COUNT(*) FROM users")->fetchColumn();
$totalPages = max(1, (int)ceil($totalUsers / $perPage));

$stmt = $pdo->prepare("SELECT * FROM users ORDER BY created_at DESC LIMIT ? OFFSET ?");
$stmt->bindValue(1, $perPage, PDO::PARAM_INT);
$stmt->bindValue(2, $offset, PDO::PARAM_INT);
$stmt->execute();
$users = $stmt->fetchAll();

$adminCount = $pdo->query("SELECT COUNT(*) FROM users WHERE role = 'admin'")->fetchColumn();
$customerCount = $pdo->query("SELECT COUNT(*) FROM users WHERE role = 'user'")->fetchColumn();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Users — VASTRA™ Admin</title>
    <link rel="icon" type="image/svg+xml" href="<?= asset("favicon.svg") ?>">
    <link href="https://fonts.googleapis.com/css2?family=Playfair+Display:ital,wght@0,400;0,500;0,600;0,700;1,400&family=DM+Sans:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="<?= url("css/style.css") ?>">
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            background: #F5F0EA;
            font-family: 'DM Sans', sans-serif;
        }

        /* ── ADMIN LAYOUT ── */
        .admin-wrap {
            display: grid;
            grid-template-columns: 220px 1fr;
            min-height: calc(100vh - 70px);
            background: #F5F0EA;
            gap: 0;
        }

        /* ─── SIDEBAR ─── */
        .admin-sidebar {
            background: #2C1810;
            padding: 0;
            border-right: none;
            min-height: calc(100vh - 70px);
            position: sticky;
            top: 70px;
            height: calc(100vh - 70px);
            overflow-y: auto;
        }
        .admin-sidebar::-webkit-scrollbar {
            width: 4px;
        }
        .admin-sidebar::-webkit-scrollbar-thumb {
            background: #C9A84C;
            border-radius: 4px;
        }

        .admin-sidebar .sidebar-brand {
            padding: 24px 24px 20px;
            font-family: 'Playfair Display', serif;
            font-size: 18px;
            font-weight: 700;
            color: #C9A84C;
            letter-spacing: 2px;
            border-bottom: 1px solid rgba(201,168,76,0.15);
            margin-bottom: 8px;
            background: rgba(201,168,76,0.05);
        }
        .admin-sidebar .sidebar-brand span {
            color: #8A6A5A;
            font-size: 10px;
            letter-spacing: 3px;
            display: block;
            font-weight: 400;
            font-family: 'DM Sans', sans-serif;
            margin-top: 4px;
        }

        .admin-sidebar a {
            display: flex;
            align-items: center;
            gap: 12px;
            padding: 12px 24px;
            color: #B8A090;
            text-decoration: none;
            font-size: 13px;
            font-weight: 400;
            transition: all 0.2s ease;
            border-left: 3px solid transparent;
            position: relative;
        }
        .admin-sidebar a:hover {
            color: #F5F0EA;
            background: rgba(201,168,76,0.08);
        }
        .admin-sidebar a.active {
            color: #F5F0EA;
            border-left-color: #C9A84C;
            background: rgba(201,168,76,0.12);
            font-weight: 500;
        }
        .admin-sidebar a.active::before {
            content: '';
            position: absolute;
            left: 0;
            top: 0;
            bottom: 0;
            width: 3px;
            background: #C9A84C;
        }
        .admin-sidebar a svg {
            flex-shrink: 0;
            opacity: 0.6;
        }
        .admin-sidebar a:hover svg,
        .admin-sidebar a.active svg {
            opacity: 1;
        }
        .admin-sidebar .sidebar-divider {
            height: 1px;
            background: rgba(201,168,76,0.08);
            margin: 8px 24px;
        }
        .admin-sidebar .sidebar-footer {
            padding: 16px 24px;
            font-size: 11px;
            color: #6A5A4A;
            border-top: 1px solid rgba(201,168,76,0.08);
            margin-top: 8px;
        }

        /* ── MAIN CONTENT ── */
        .admin-content {
            padding: 28px 32px;
            background: #F5F0EA;
        }

        .page-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 24px;
            padding-bottom: 16px;
            border-bottom: 1px solid #E8DDD2;
        }
        .page-header h1 {
            font-family: 'Playfair Display', serif;
            font-size: 26px;
            font-weight: 600;
            color: #2C1810;
        }
        .page-header h1 small {
            font-size: 14px;
            font-weight: 400;
            color: #8A7A6A;
            font-family: 'DM Sans', sans-serif;
        }
        .page-header .count {
            font-size: 13px;
            color: #8A7A6A;
            background: #FDFBF9;
            padding: 6px 16px;
            border-radius: 30px;
            border: 1px solid #E8DDD2;
        }

        /* ── ALERT ── */
        .alert {
            padding: 14px 20px;
            border-radius: 8px;
            margin-bottom: 20px;
            font-size: 13px;
            border: 1px solid transparent;
        }
        .alert-success {
            background: #E8F5E9;
            border-color: #C6F6D5;
            color: #166534;
        }

        /* ── STATS GRID ── */
        .stats-grid {
            display: grid;
            grid-template-columns: repeat(3, 1fr);
            gap: 16px;
            margin-bottom: 24px;
        }
        .stat-card {
            background: #FDFBF9;
            border: 1px solid #E8DDD2;
            border-radius: 12px;
            padding: 16px 20px;
            transition: all 0.2s ease;
        }
        .stat-card:hover {
            transform: translateY(-2px);
            box-shadow: 0 8px 24px rgba(44,24,16,0.06);
        }
        .stat-card .number {
            font-family: 'Playfair Display', serif;
            font-size: 28px;
            font-weight: 700;
            color: #6B1F2A;
        }
        .stat-card .label {
            font-size: 12px;
            color: #8A7A6A;
            margin-top: 2px;
            font-weight: 500;
            letter-spacing: 0.5px;
        }

        /* ── TABLE ── */
        .table-card {
            background: #FDFBF9;
            border: 1px solid #E8DDD2;
            border-radius: 12px;
            overflow: hidden;
        }

        .admin-table {
            width: 100%;
            border-collapse: collapse;
            font-size: 13px;
        }
        .admin-table th {
            text-align: left;
            padding: 12px 18px;
            background: #FAF6F0;
            font-weight: 600;
            color: #5A4A3A;
            font-size: 11px;
            text-transform: uppercase;
            letter-spacing: 0.5px;
            border-bottom: 2px solid #E8DDD2;
        }
        .admin-table td {
            padding: 12px 18px;
            border-bottom: 1px solid #F0ECE6;
            color: #2C1810;
            vertical-align: middle;
        }
        .admin-table tr:last-child td {
            border-bottom: none;
        }
        .admin-table tr:hover td {
            background: #FAF6F0;
        }

        /* ── AVATAR ── */
        .user-avatar {
            width: 38px;
            height: 38px;
            border-radius: 50%;
            background: linear-gradient(135deg, #6B1F2A 0%, #4A1520 100%);
            color: #C9A84C;
            display: flex;
            align-items: center;
            justify-content: center;
            font-weight: 600;
            font-size: 15px;
            flex-shrink: 0;
            box-shadow: 0 2px 8px rgba(107,31,42,0.15);
        }

        /* ── ROLE BADGE ── */
        .role-badge {
            display: inline-block;
            padding: 3px 16px;
            border-radius: 30px;
            font-size: 11px;
            font-weight: 600;
            letter-spacing: 0.3px;
        }
        .role-admin { 
            background: #2C1810; 
            color: #C9A84C; 
        }
        .role-user { 
            background: #E8F5E9; 
            color: #166534; 
        }

        /* ─── ACTION DROPDOWN ─── */
        .action-group {
            display: flex;
            gap: 6px;
            align-items: center;
            flex-wrap: wrap;
        }

        .action-dropdown {
            position: relative;
            display: inline-block;
        }

        .action-dropdown-trigger {
            padding: 6px 16px;
            border-radius: 4px;
            font-size: 11px;
            font-weight: 600;
            font-family: 'DM Sans', sans-serif;
            background: #FAF6F0;
            color: #4A3728;
            border: 1px solid #E8DDD2;
            cursor: pointer;
            transition: all 0.25s ease;
            display: flex;
            align-items: center;
            gap: 6px;
            white-space: nowrap;
            letter-spacing: 0.3px;
        }
        .action-dropdown-trigger:hover {
            border-color: #C9A84C;
            color: #2C1810;
            background: #F5F0EA;
        }
        .action-dropdown-trigger .arrow {
            transition: transform 0.3s ease;
            font-size: 8px;
            margin-left: 2px;
            color: #B8A99A;
        }
        .action-dropdown.open .action-dropdown-trigger .arrow {
            transform: rotate(180deg);
        }
        .action-dropdown.open .action-dropdown-trigger {
            border-color: #C9A84C;
            background: #F5F0EA;
        }

        .action-dropdown-menu {
            position: absolute;
            top: calc(100% + 6px);
            right: 0;
            min-width: 160px;
            background: #FFFFFF;
            border: 1px solid #E8DDD2;
            border-radius: 8px;
            box-shadow: 0 12px 40px rgba(44,24,16,0.12);
            padding: 4px 0;
            z-index: 100;
            opacity: 0;
            visibility: hidden;
            transform: translateY(-8px) scale(0.98);
            transition: all 0.2s ease;
            transform-origin: top right;
        }
        .action-dropdown.open .action-dropdown-menu {
            opacity: 1;
            visibility: visible;
            transform: translateY(0) scale(1);
        }

        .action-dropdown-item {
            display: flex;
            align-items: center;
            gap: 10px;
            padding: 8px 16px;
            font-size: 12px;
            font-weight: 500;
            font-family: 'DM Sans', sans-serif;
            color: #4A3728;
            text-decoration: none;
            cursor: pointer;
            transition: all 0.15s ease;
            border: none;
            background: none;
            width: 100%;
            text-align: left;
        }
        .action-dropdown-item:hover {
            background: #FAF6F0;
            color: #2C1810;
        }
        .action-dropdown-item .icon {
            font-size: 14px;
            opacity: 0.6;
            width: 20px;
            text-align: center;
        }
        .action-dropdown-item:hover .icon {
            opacity: 1;
        }
        .action-dropdown-item.danger {
            color: #DC2626;
        }
        .action-dropdown-item.danger:hover {
            background: #FDE8E8;
        }

        .action-dropdown-divider {
            height: 1px;
            background: #F0ECE6;
            margin: 4px 12px;
        }

        /* ── EMPTY STATE ── */
        .empty-state {
            text-align: center;
            padding: 60px 20px;
            color: #8A7A6A;
        }
        .empty-state .icon {
            font-size: 48px;
            display: block;
            margin-bottom: 12px;
        }
        .empty-state p {
            font-size: 14px;
        }

        /* ── PAGINATION ── */
        .pagination {
            display: flex;
            gap: 6px;
            justify-content: center;
            margin-top: 20px;
            flex-wrap: wrap;
        }
        .pagination a {
            padding: 6px 14px;
            border: 1px solid #E8DDD2;
            border-radius: 4px;
            text-decoration: none;
            font-size: 13px;
            color: #4A3728;
            transition: all 0.15s;
            background: #FDFBF9;
        }
        .pagination a:hover {
            border-color: #C9A84C;
            background: #FAF6F0;
        }
        .pagination a.active {
            background: #6B1F2A;
            color: #fff;
            border-color: #6B1F2A;
        }

        /* ── RESPONSIVE ── */
        @media (max-width: 1024px) {
            .admin-wrap {
                grid-template-columns: 1fr;
            }
            .admin-sidebar {
                display: flex;
                overflow-x: auto;
                padding: 8px 16px;
                gap: 2px;
                border-right: none;
                border-bottom: 1px solid rgba(201,168,76,0.15);
                background: #2C1810;
                min-height: auto;
                height: auto;
                position: static;
                top: 0;
            }
            .admin-sidebar .sidebar-brand {
                display: none;
            }
            .admin-sidebar a {
                white-space: nowrap;
                border-left: none;
                border-bottom: 3px solid transparent;
                padding: 10px 16px;
                font-size: 12px;
            }
            .admin-sidebar a.active {
                border-bottom-color: #C9A84C;
                border-left: none;
            }
            .admin-sidebar a.active::before {
                display: none;
            }
            .admin-sidebar .sidebar-divider,
            .admin-sidebar .sidebar-footer {
                display: none;
            }
            .admin-content {
                padding: 20px;
            }
        }

        @media (max-width: 768px) {
            .stats-grid {
                grid-template-columns: repeat(2, 1fr);
                gap: 12px;
            }
            .admin-content {
                padding: 16px;
            }
            .page-header h1 {
                font-size: 20px;
            }
            .admin-table {
                font-size: 12px;
            }
            .admin-table th,
            .admin-table td {
                padding: 10px 12px;
            }
            .action-group {
                flex-wrap: wrap;
            }
            .action-dropdown-trigger {
                padding: 5px 12px;
                font-size: 10px;
            }
            .action-dropdown-menu {
                min-width: 140px;
                right: -8px;
            }
            .page-header {
                flex-wrap: wrap;
                gap: 8px;
            }
        }

        @media (max-width: 480px) {
            .stats-grid {
                grid-template-columns: 1fr 1fr;
                gap: 8px;
            }
            .stat-card {
                padding: 12px 14px;
            }
            .stat-card .number {
                font-size: 20px;
            }
            .admin-content {
                padding: 12px;
            }
            .page-header {
                flex-direction: column;
                align-items: flex-start;
                gap: 4px;
            }
            .page-header h1 {
                font-size: 18px;
            }
            .admin-table {
                font-size: 11px;
            }
            .admin-table th,
            .admin-table td {
                padding: 8px 10px;
            }
            .user-avatar {
                width: 32px;
                height: 32px;
                font-size: 13px;
            }
            .action-group {
                flex-direction: column;
                gap: 6px;
                width: 100%;
            }
            .action-dropdown {
                width: 100%;
            }
            .action-dropdown-trigger {
                width: 100%;
                justify-content: center;
                padding: 8px 16px;
            }
            .action-dropdown-menu {
                right: 0;
                left: 0;
                min-width: unset;
            }
        }
    </style>
</head>
<body>

<?php include '../includes/navbar.php'; ?>

<div class="admin-wrap">

    <!-- ─── SIDEBAR ─── -->
    <?php include_once __DIR__ . '/../includes/admin_sidebar.php'; ?>

    <!-- ─── MAIN CONTENT ─── -->
    <main class="admin-content">

        <!-- ─── HEADER ─── -->
        <div class="page-header">
            <h1>Users <small>· Manage customers & admins</small></h1>
            <span class="count"><?= $totalUsers ?> users</span>
        </div>

        <!-- ─── ALERTS ─── -->
        <?php if (isset($_GET['updated'])): ?>
            <div class="alert alert-success">✓ User role updated successfully.</div>
        <?php endif; ?>
        
        <?php if (isset($_GET['deleted'])): ?>
            <div class="alert alert-success">✓ User deleted successfully.</div>
        <?php endif; ?>

        <!-- ─── STATS ─── -->
        <div class="stats-grid">
            <div class="stat-card">
                <div class="number"><?= $totalUsers ?></div>
                <div class="label">Total Users</div>
            </div>
            <div class="stat-card">
                <div class="number"><?= $customerCount ?></div>
                <div class="label">Customers</div>
            </div>
            <div class="stat-card">
                <div class="number"><?= $adminCount ?></div>
                <div class="label">Admins</div>
            </div>
        </div>

        <!-- ─── TABLE ─── -->
        <div class="table-card">
            <div style="overflow-x:auto;">
                <table class="admin-table">
                    <thead>
                        <tr>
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
                                <td colspan="6">
                                    <div class="empty-state">
                                        <span class="icon">👥</span>
                                        <p>No users found</p>
                                    </div>
                                </td>
                            </tr>
                        <?php else: ?>
                            <?php foreach ($users as $user): ?>
                                <tr>
                                    <td>
                                        <div style="display:flex; align-items:center; gap:12px;">
                                            <div class="user-avatar">
                                                <?= strtoupper(substr($user['name'], 0, 1)) ?>
                                            </div>
                                            <div>
                                                <div style="font-weight:500; font-size:13px; color:#2C1810;"><?= htmlspecialchars($user['name']) ?></div>
                                                <div style="font-size:11px; color:#8A7A6A;">ID: <?= $user['id'] ?></div>
                                            </div>
                                        </div>
                                    </td>
                                    <td style="font-size:13px; color:#2C1810;"><?= htmlspecialchars($user['email']) ?></td>
                                    <td style="font-size:13px; color:#2C1810;"><?= htmlspecialchars($user['phone'] ?? '—') ?></td>
                                    <td>
                                        <span class="role-badge role-<?= $user['role'] ?>">
                                            <?= ucfirst($user['role']) ?>
                                        </span>
                                    </td>
                                    <td style="font-size:12px; color:#8A7A6A;"><?= date('d M Y', strtotime($user['created_at'])) ?></td>
                                    <td>
                                        <div class="action-group">

                                            <!-- ─── ACTION DROPDOWN ─── -->
                                            <div class="action-dropdown" id="dropdown-<?= $user['id'] ?>">
                                                <button class="action-dropdown-trigger" onclick="toggleDropdown(<?= $user['id'] ?>)">
                                                    Actions
                                                    <span class="arrow">▼</span>
                                                </button>
                                                <div class="action-dropdown-menu">
                                                    <?php if ($user['id'] != $_SESSION['user_id']): ?>
                                                        <!-- Update Role -->
                                                        <form method="POST" style="display:contents;">
                                                            <?php csrfField(); ?>
                                                            <input type="hidden" name="user_id" value="<?= $user['id'] ?>">
                                                            <input type="hidden" name="role" value="<?= $user['role'] === 'admin' ? 'user' : 'admin' ?>">
                                                            <button type="submit" name="update_role" class="action-dropdown-item">
                                                                <span class="icon">🔄</span>
                                                                Make <?= $user['role'] === 'admin' ? 'User' : 'Admin' ?>
                                                            </button>
                                                        </form>
                                                        
                                                        <div class="action-dropdown-divider"></div>
                                                        
                                                        <!-- Delete User -->
                                                        <a href="?delete=<?= $user['id'] ?>&<?= csrfQueryParam() ?>" 
                                                           class="action-dropdown-item danger" 
                                                           onclick="return confirm('Delete this user?')">
                                                            <span class="icon">🗑️</span>
                                                            Delete User
                                                        </a>
                                                    <?php else: ?>
                                                        <div class="action-dropdown-item" style="opacity:0.6;cursor:default;justify-content:center;font-size:11px;color:#8A7A6A;">
                                                            You can't change your own role
                                                        </div>
                                                    <?php endif; ?>
                                                </div>
                                            </div>

                                        </div>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>

        <!-- ─── PAGINATION ─── -->
        <?php if ($totalPages > 1): ?>
            <div class="pagination">
                <?php for ($p = 1; $p <= $totalPages; $p++): ?>
                    <a href="?page=<?= $p ?>" class="<?= $p === $page ? 'active' : '' ?>">
                        <?= $p ?>
                    </a>
                <?php endfor; ?>
            </div>
        <?php endif; ?>

    </main>
</div>

<script>
// ─── TOGGLE DROPDOWN ───
function toggleDropdown(userId) {
    const dropdown = document.getElementById('dropdown-' + userId);
    if (!dropdown) return;
    
    // Close all other dropdowns
    document.querySelectorAll('.action-dropdown.open').forEach(d => {
        if (d.id !== 'dropdown-' + userId) {
            d.classList.remove('open');
        }
    });
    
    dropdown.classList.toggle('open');
}

// ─── CLOSE DROPDOWN ON CLICK OUTSIDE ───
document.addEventListener('click', function(e) {
    if (!e.target.closest('.action-dropdown')) {
        document.querySelectorAll('.action-dropdown.open').forEach(d => {
            d.classList.remove('open');
        });
    }
});

// ─── CLOSE DROPDOWN ON ESCAPE ───
document.addEventListener('keydown', function(e) {
    if (e.key === 'Escape') {
        document.querySelectorAll('.action-dropdown.open').forEach(d => {
            d.classList.remove('open');
        });
    }
});
</script>

</body>
</html>