<?php
require_once '../config/db.php';
require_once '../includes/auth.php';
require_once '../includes/csrf.php';
requireAdmin();
$admin_active = 'reviews';

// Delete a review
if (isset($_GET['delete'])) {
    csrfVerifyGet();

    $id = (int)$_GET['delete'];
    $pdo->prepare("DELETE FROM reviews WHERE id = ?")->execute([$id]);
    header('Location: reviews.php?deleted=1');
    exit;
}

// Optional filter by rating
$ratingFilter = isset($_GET['rating']) ? (int)$_GET['rating'] : 0;

$sql = "
    SELECT rv.*, u.name AS reviewer_name, u.email AS reviewer_email, s.name AS saree_name, s.id AS saree_id
    FROM reviews rv
    JOIN users u ON rv.user_id = u.id
    JOIN sarees s ON rv.saree_id = s.id
";
$params = [];
if ($ratingFilter >= 1 && $ratingFilter <= 5) {
    $sql .= " WHERE rv.rating = ?";
    $params[] = $ratingFilter;
}
$sql .= " ORDER BY rv.created_at DESC";

$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$reviews = $stmt->fetchAll();

$totalCount = (int)$pdo->query("SELECT COUNT(*) FROM reviews")->fetchColumn();
$avgRatingOverall = (float)($pdo->query("SELECT COALESCE(AVG(rating),0) FROM reviews")->fetchColumn());
$lowRatingCount = (int)$pdo->query("SELECT COUNT(*) FROM reviews WHERE rating <= 2")->fetchColumn();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Reviews — VASTRA™ Admin</title>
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

        /* ── STATS ROW ── */
        .stats-row {
            display: flex;
            gap: 20px;
            margin-bottom: 25px;
            flex-wrap: wrap;
        }
        .stat-card {
            background: #FDFBF9;
            border: 1px solid #E8DDD2;
            border-radius: 12px;
            padding: 20px 30px;
            text-align: center;
            flex: 0 1 auto;
            min-width: 140px;
        }
        .stat-number {
            font-size: 32px;
            font-weight: 700;
            color: #6B1F2A;
            font-family: 'DM Sans', sans-serif;
        }
        .stat-number.warn { 
            color: #C62828; 
        }
        .stat-card .label {
            font-size: 12px;
            color: #8A7A6A;
            margin-top: 4px;
        }

        /* ── FILTERS ── */
        .filter-bar {
            display: flex;
            gap: 8px;
            flex-wrap: wrap;
            margin-bottom: 20px;
        }
        .filter-btn {
            padding: 8px 18px;
            border-radius: 30px;
            text-decoration: none;
            background: #FDFBF9;
            border: 1px solid #E8DDD2;
            color: #4A3728;
            font-size: 12px;
            font-weight: 500;
            transition: all 0.2s;
            font-family: 'DM Sans', sans-serif;
        }
        .filter-btn:hover {
            border-color: #C9A84C;
            transform: translateY(-1px);
            box-shadow: 0 4px 12px rgba(44,24,16,0.06);
        }
        .filter-btn.active {
            background: #6B1F2A;
            color: #F5F0EA;
            border-color: #6B1F2A;
        }

        /* ── REVIEW CARDS ── */
        .review-card {
            background: #FDFBF9;
            border: 1px solid #E8DDD2;
            border-radius: 12px;
            padding: 18px 20px;
            margin-bottom: 16px;
            transition: all 0.2s;
        }
        .review-card:hover {
            border-color: #D5C8B8;
        }
        .review-card.low-rating {
            border-left: 4px solid #C62828;
            background: #FFF8F8;
        }
        .review-top-row {
            display: flex;
            justify-content: space-between;
            align-items: flex-start;
            flex-wrap: wrap;
            gap: 10px;
            margin-bottom: 10px;
        }
        .review-meta strong {
            color: #2C1810;
            font-size: 14px;
        }
        .review-meta .email {
            color: #8A7A6A;
            font-size: 12px;
            margin-left: 4px;
        }
        .review-saree {
            font-size: 12.5px;
            color: #6B1F2A;
            font-weight: 600;
            margin-top: 3px;
        }
        .review-saree a { 
            color: inherit; 
            text-decoration: none; 
        }
        .review-saree a:hover { 
            text-decoration: underline; 
        }
        .review-stars {
            color: #C9A84C;
            font-size: 15px;
            white-space: nowrap;
        }
        .review-date {
            font-size: 11px;
            color: #8A7A6A;
        }
        .review-text {
            color: #4A3728;
            line-height: 1.6;
            background: #FAF6F0;
            padding: 12px 16px;
            border-radius: 8px;
            font-size: 13.5px;
            margin-bottom: 12px;
        }
        .review-actions {
            display: flex;
            justify-content: flex-end;
        }
        .btn-sm {
            padding: 6px 16px;
            border-radius: 6px;
            text-decoration: none;
            font-size: 12px;
            font-weight: 500;
            cursor: pointer;
            border: none;
            font-family: 'DM Sans', sans-serif;
            transition: all 0.2s;
        }
        .btn-delete {
            background: #FFEBEE;
            color: #C62828;
        }
        .btn-delete:hover {
            background: #FDE8E8;
            transform: translateY(-1px);
        }

        /* ── EMPTY STATE ── */
        .empty-state {
            text-align: center;
            padding: 60px 20px;
            color: #8A7A6A;
        }
        .empty-state .icon {
            font-size: 32px;
            display: block;
            margin-bottom: 12px;
        }
        .empty-state p {
            font-size: 15px;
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
            .admin-content {
                padding: 16px;
            }
            .page-header h1 {
                font-size: 20px;
            }
            .stat-card {
                padding: 16px 20px;
                min-width: 100px;
                flex: 1 1 auto;
            }
            .stat-number {
                font-size: 24px;
            }
            .filter-btn {
                font-size: 11px;
                padding: 6px 14px;
            }
            .review-card {
                padding: 14px 16px;
            }
            .review-top-row {
                flex-direction: column;
                align-items: flex-start;
            }
            .page-header {
                flex-wrap: wrap;
                gap: 8px;
            }
        }

        @media (max-width: 480px) {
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
            .stats-row {
                gap: 10px;
            }
            .stat-card {
                padding: 12px 16px;
                min-width: 80px;
            }
            .stat-number {
                font-size: 20px;
            }
            .filter-bar {
                gap: 4px;
            }
            .filter-btn {
                font-size: 10px;
                padding: 4px 12px;
            }
            .review-text {
                font-size: 12.5px;
                padding: 10px 12px;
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
            <h1>Reviews <small>· Customer feedback</small></h1>
            <span class="count"><?= $totalCount ?> reviews</span>
        </div>

        <!-- ─── ALERT ─── -->
        <?php if (isset($_GET['deleted'])): ?>
            <div class="alert alert-success">✓ Review deleted successfully.</div>
        <?php endif; ?>

        <!-- ─── STATS ─── -->
        <div class="stats-row">
            <div class="stat-card">
                <div class="stat-number"><?= $totalCount ?></div>
                <div class="label">Total Reviews</div>
            </div>
            <div class="stat-card">
                <div class="stat-number"><?= number_format($avgRatingOverall, 1) ?> ★</div>
                <div class="label">Average Rating</div>
            </div>
            <div class="stat-card">
                <div class="stat-number <?= $lowRatingCount > 0 ? 'warn' : '' ?>"><?= $lowRatingCount ?></div>
                <div class="label">1–2★ Reviews</div>
            </div>
        </div>

        <!-- ─── FILTERS ─── -->
        <div class="filter-bar">
            <a href="reviews.php" class="filter-btn <?= $ratingFilter === 0 ? 'active' : '' ?>">All</a>
            <?php for ($f = 5; $f >= 1; $f--): ?>
                <a href="?rating=<?= $f ?>" class="filter-btn <?= $ratingFilter === $f ? 'active' : '' ?>"><?= $f ?>★</a>
            <?php endfor; ?>
        </div>

        <!-- ─── REVIEWS ─── -->
        <?php if (empty($reviews)): ?>
            <div class="empty-state">
                <span class="icon">⭐</span>
                <p>No reviews found<?= $ratingFilter ? ' for this rating' : '' ?> yet.</p>
            </div>
        <?php else: ?>
            <?php foreach ($reviews as $rev): ?>
                <div class="review-card <?= $rev['rating'] <= 2 ? 'low-rating' : '' ?>">
                    <div class="review-top-row">
                        <div class="review-meta">
                            <strong><?= htmlspecialchars($rev['reviewer_name']) ?></strong>
                            <span class="email">(<?= htmlspecialchars($rev['reviewer_email']) ?>)</span>
                            <div class="review-saree">
                                🥻 <a href="<?= url('product.php?id=' . $rev['saree_id']) ?>" target="_blank"><?= htmlspecialchars($rev['saree_name']) ?></a>
                            </div>
                        </div>
                        <div style="text-align:right;">
                            <div class="review-stars">
                                <?php for ($s = 1; $s <= 5; $s++): ?>
                                    <?= $s <= $rev['rating'] ? '★' : '☆' ?>
                                <?php endfor; ?>
                            </div>
                            <div class="review-date"><?= date('d M Y, h:i A', strtotime($rev['created_at'])) ?></div>
                        </div>
                    </div>

                    <?php if (!empty($rev['review_text'])): ?>
                        <div class="review-text"><?= nl2br(htmlspecialchars($rev['review_text'])) ?></div>
                    <?php endif; ?>

                    <div class="review-actions">
                        <a href="?delete=<?= (int)$rev['id'] ?>&<?= csrfTokenQS() ?>"
                           class="btn-sm btn-delete"
                           onclick="return confirm('Delete this review? This cannot be undone.')">
                           🗑️ Delete
                        </a>
                    </div>
                </div>
            <?php endforeach; ?>
        <?php endif; ?>

    </main>
</div>

</body>
</html>