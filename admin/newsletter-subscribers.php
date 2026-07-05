<?php
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../includes/auth.php';
requireAdmin();

// Get all subscribers with pagination
$page = isset($_GET['page']) ? (int)$_GET['page'] : 1;
$limit = 50;
$offset = ($page - 1) * $limit;

// Get total count
$countStmt = $pdo->query("SELECT COUNT(*) FROM newsletter_subscribers");
$total = $countStmt->fetchColumn();
$totalPages = ceil($total / $limit);

// Get subscribers
$stmt = $pdo->prepare("
    SELECT id, email, status, subscribed_at 
    FROM newsletter_subscribers 
    ORDER BY subscribed_at DESC 
    LIMIT ? OFFSET ?
");
$stmt->execute([$limit, $offset]);
$subscribers = $stmt->fetchAll();

// Handle bulk actions
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    $ids = $_POST['ids'] ?? [];
    $action = $_POST['action'];
    
    if (!empty($ids)) {
        $placeholders = implode(',', array_fill(0, count($ids), '?'));
        if ($action === 'export') {
            // Export selected
            header('Content-Type: text/csv');
            header('Content-Disposition: attachment; filename="subscribers.csv"');
            $output = fopen('php://output', 'w');
            fputcsv($output, ['Email', 'Status', 'Subscribed At']);
            $stmt = $pdo->prepare("SELECT email, status, subscribed_at FROM newsletter_subscribers WHERE id IN ($placeholders)");
            $stmt->execute($ids);
            while ($row = $stmt->fetch()) {
                fputcsv($output, [$row['email'], $row['status'], $row['subscribed_at']]);
            }
            fclose($output);
            exit;
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Subscribers — VASTRA Admin</title>
    <link rel="icon" type="image/svg+xml" href="<?= asset("favicon.svg") ?>">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Playfair+Display:ital,wght@0,400;0,500;0,600;0,700;0,800;1,400;1,500;1,600;1,700&family=DM+Sans:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="<?= url("css/style.css") ?>">
    <style>
        body { background: #F8F5F0; font-family: 'DM Sans', sans-serif; }
        .admin-wrap { max-width: 1200px; margin: 0 auto; padding: 32px 5% 60px; }
        
        .header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 24px;
            flex-wrap: wrap;
            gap: 16px;
        }
        
        .header h1 {
            font-family: 'Playfair Display', serif;
            font-size: 1.8rem;
            font-weight: 600;
            color: #2C1215;
        }
        
        .header p {
            color: #8A7A6A;
            font-size: 0.85rem;
        }
        
        .table-wrap {
            background: #FFFFFF;
            border-radius: 16px;
            border: 1px solid rgba(201, 168, 76, 0.06);
            overflow: hidden;
            box-shadow: 0 2px 12px rgba(0,0,0,0.02);
        }
        
        table {
            width: 100%;
            border-collapse: collapse;
        }
        
        th {
            text-align: left;
            padding: 14px 18px;
            background: #FAF8F5;
            font-size: 0.7rem;
            font-weight: 600;
            text-transform: uppercase;
            letter-spacing: 0.5px;
            color: #8A7A6A;
            border-bottom: 1px solid #F0EBE5;
        }
        
        td {
            padding: 12px 18px;
            border-bottom: 1px solid #F5F0EA;
            font-size: 0.82rem;
        }
        
        tr:hover td {
            background: #FAF8F5;
        }
        
        .status-badge {
            padding: 2px 12px;
            border-radius: 20px;
            font-size: 0.6rem;
            font-weight: 600;
            text-transform: uppercase;
        }
        
        .status-badge.active {
            background: #F0F5EA;
            color: #2C1215;
        }
        
        .status-badge.unsubscribed {
            background: #FDF0F0;
            color: #6B1F2A;
        }
        
        .btn-back {
            display: inline-block;
            padding: 8px 20px;
            background: transparent;
            color: #8A7A6A;
            border: 1px solid #E8E0D8;
            border-radius: 8px;
            text-decoration: none;
            font-size: 0.78rem;
            transition: all 0.3s ease;
        }
        
        .btn-back:hover {
            border-color: #C9A84C;
            color: #2C1215;
        }
        
        .pagination {
            display: flex;
            justify-content: center;
            gap: 6px;
            padding: 16px;
        }
        
        .pagination a, .pagination span {
            padding: 6px 14px;
            border-radius: 6px;
            font-size: 0.78rem;
            text-decoration: none;
            color: #8A7A6A;
            transition: all 0.3s ease;
        }
        
        .pagination a:hover {
            background: #F5F0E8;
            color: #2C1215;
        }
        
        .pagination .active {
            background: #2C1215;
            color: #C9A84C;
        }
        
        @media (max-width: 768px) {
            .header { flex-direction: column; align-items: flex-start; }
            table { font-size: 0.75rem; }
            th, td { padding: 10px 12px; }
        }
    </style>
</head>
<body>

<?php include __DIR__ . '/../includes/navbar.php'; ?>

<div class="admin-wrap">
    
    <div class="header">
        <div>
            <h1>👥 Subscribers</h1>
            <p>Manage your newsletter subscribers</p>
        </div>
        <a href="<?= url('admin/newsletter.php') ?>" class="btn-back">← Back to Dashboard</a>
    </div>
    
    <div class="table-wrap">
        <table>
            <thead>
                <tr>
                    <th>Email</th>
                    <th>Status</th>
                    <th>Subscribed</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($subscribers)): ?>
                    <tr>
                        <td colspan="3" style="text-align:center; padding:40px; color:#8A7A6A;">
                            No subscribers yet
                        </td>
                    </tr>
                <?php else: ?>
                    <?php foreach ($subscribers as $sub): ?>
                        <tr>
                            <td><?= htmlspecialchars($sub['email']) ?></td>
                            <td>
                                <span class="status-badge <?= $sub['status'] ?>">
                                    <?= $sub['status'] ?>
                                </span>
                            </td>
                            <td><?= date('M d, Y', strtotime($sub['subscribed_at'])) ?></td>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
        
        <?php if ($totalPages > 1): ?>
            <div class="pagination">
                <?php for ($i = 1; $i <= $totalPages; $i++): ?>
                    <a href="?page=<?= $i ?>" class="<?= $i === $page ? 'active' : '' ?>">
                        <?= $i ?>
                    </a>
                <?php endfor; ?>
            </div>
        <?php endif; ?>
    </div>
    
</div>

<?php include __DIR__ . '/../includes/footer.php'; ?>

</body>
</html>