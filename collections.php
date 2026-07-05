<?php
// Start session if not already started
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once __DIR__ . '/config/db.php';
require_once __DIR__ . '/includes/auth.php';

// Check for welcome message from session (after subscription)
$welcome_message = '';
$welcome_type = '';

if (isset($_SESSION['subscription_message'])) {
    $welcome_message = $_SESSION['subscription_message'];
    $welcome_type = $_SESSION['subscription_type'] ?? 'success';
    unset($_SESSION['subscription_message']);
    unset($_SESSION['subscription_type']);
}

// Get the collection ID if viewing a single post
$id = isset($_GET['id']) ? (int)$_GET['id'] : 0;

// If ID is provided, show single collection view
if ($id > 0) {
    try {
        $stmt = $pdo->prepare("
            SELECT id, subject, content, collection_name, sent_at, view_count 
            FROM newsletter_posts 
            WHERE id = ? AND is_public = 1
        ");
        $stmt->execute([$id]);
        $post = $stmt->fetch();
        
        if (!$post) {
            header('Location: ' . url('collections.php'));
            exit;
        }
        
        // Increment view count
        $stmt = $pdo->prepare("UPDATE newsletter_posts SET view_count = view_count + 1 WHERE id = ?");
        $stmt->execute([$id]);
        
    } catch (PDOException $e) {
        header('Location: ' . url('collections.php'));
        exit;
    }
} else {
    // Show all collections
    try {
        $stmt = $pdo->prepare("
            SELECT id, subject, content, collection_name, excerpt, view_count, sent_at 
            FROM newsletter_posts 
            WHERE is_public = 1 
            ORDER BY sent_at DESC
        ");
        $stmt->execute();
        $collections = $stmt->fetchAll();
    } catch (PDOException $e) {
        $collections = [];
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= $id > 0 ? htmlspecialchars($post['subject']) . ' — VASTRA™' : 'The Edit — VASTRA™' ?></title>
    <link rel="icon" type="image/svg+xml" href="<?= asset("favicon.svg") ?>">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Playfair+Display:ital,wght@0,400;0,500;0,600;0,700;0,800;1,400;1,500;1,600;1,700&family=DM+Sans:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="<?= url("css/style.css") ?>">
    <style>
        /* ============================================================
           COLLECTIONS - PUBLIC PAGE
           ============================================================ */
        
        * { margin: 0; padding: 0; box-sizing: border-box; }
        
        body {
            background: #F8F5F0;
            font-family: 'DM Sans', sans-serif;
            color: #2C1215;
        }
        
        /* ─── BANNER ─── */
        .banner {
            background: linear-gradient(135deg, #1A0A0C 0%, #2C1215 50%, #3D1A1F 100%);
            padding: 56px 5% 48px;
            text-align: center;
            position: relative;
            overflow: hidden;
        }
        
        .banner::before {
            content: '✦';
            position: absolute;
            top: -30px;
            right: 10%;
            font-size: 140px;
            color: rgba(201, 168, 76, 0.04);
            font-family: 'Playfair Display', serif;
        }
        
        .banner::after {
            content: '';
            position: absolute;
            bottom: 0;
            left: 20%;
            right: 20%;
            height: 2px;
            background: linear-gradient(90deg, transparent, #C9A84C, transparent);
            opacity: 0.3;
        }
        
        .banner h1 {
            font-family: 'Playfair Display', serif;
            font-size: 2.6rem;
            font-weight: 600;
            color: #FFFFFF;
            letter-spacing: 1px;
            position: relative;
        }
        
        .banner h1 em {
            color: #C9A84C;
            font-style: italic;
        }
        
        .banner p {
            color: rgba(255,255,255,0.35);
            font-size: 0.95rem;
            font-weight: 300;
            margin-top: 4px;
            letter-spacing: 0.5px;
            position: relative;
        }
        
        /* ─── WELCOME MESSAGE ─── */
        .welcome-wrap {
            max-width: 1100px;
            margin: 0 auto;
            padding: 0 5%;
        }
        
        .alert {
            padding: 16px 24px;
            border-radius: 12px;
            margin-top: 24px;
            font-size: 0.9rem;
            display: flex;
            align-items: center;
            gap: 14px;
            font-weight: 400;
            line-height: 1.6;
            animation: alertSlideIn 0.5s ease forwards;
        }
        
        @keyframes alertSlideIn {
            from {
                opacity: 0;
                transform: translateY(-12px);
            }
            to {
                opacity: 1;
                transform: translateY(0);
            }
        }
        
        .alert-success {
            background: #F0F5EA;
            border: 1px solid rgba(201, 168, 76, 0.25);
            color: #2C1215;
        }
        
        .alert-success .icon {
            color: #C9A84C;
            font-size: 1.4rem;
        }
        
        .alert-error {
            background: #FDF0F0;
            border: 1px solid rgba(107, 31, 42, 0.15);
            color: #6B1F2A;
        }
        
        .alert-error .icon {
            color: #6B1F2A;
            font-size: 1.4rem;
        }
        
        .alert-info {
            background: #F5F0E8;
            border: 1px solid rgba(201, 168, 76, 0.15);
            color: #8A7A6A;
        }
        
        .alert-info .icon {
            color: #C9A84C;
            font-size: 1.4rem;
        }
        
        /* ─── SINGLE POST VIEW ─── */
        .single-view .main {
            max-width: 800px;
            margin: 0 auto;
            padding: 48px 5% 60px;
        }

        .single-view .back-link {
            display: inline-flex;
            align-items: center;
            gap: 6px;
            color: #8A7A6A;
            text-decoration: none;
            font-size: 0.85rem;
            transition: color 0.2s ease;
            margin-bottom: 24px;
        }
        .single-view .back-link:hover { color: #2C1215; }

        .single-view .post-card {
            background: #FFFFFF;
            border-radius: 16px;
            border: 1px solid rgba(201,168,76,0.06);
            padding: 40px 44px;
            box-shadow: 0 2px 16px rgba(0,0,0,0.03);
        }

        .single-view .post-card .date {
            font-size: 0.7rem;
            color: #8A7A6A;
            text-transform: uppercase;
            letter-spacing: 1.5px;
        }

        .single-view .post-card .collection-tag {
            display: inline-block;
            font-size: 0.6rem;
            font-weight: 600;
            letter-spacing: 0.5px;
            color: #C9A84C;
            background: rgba(201,168,76,0.08);
            padding: 2px 14px;
            border-radius: 20px;
            margin: 8px 0 12px;
        }

        .single-view .post-card h2 {
            font-family: 'Playfair Display', serif;
            font-size: 1.8rem;
            font-weight: 600;
            color: #2C1215;
            margin-bottom: 16px;
        }

        .single-view .post-card .content {
            font-size: 1rem;
            line-height: 1.9;
            color: #3A2A24;
            font-weight: 300;
        }

        .single-view .post-card .content p {
            margin-bottom: 16px;
        }

        .single-view .post-card .content strong {
            color: #2C1215;
            font-weight: 600;
        }

        .single-view .post-footer {
            margin-top: 24px;
            padding-top: 20px;
            border-top: 1px solid rgba(201,168,76,0.08);
            display: flex;
            justify-content: space-between;
            align-items: center;
            font-size: 0.78rem;
            color: #8A7A6A;
        }

        .single-view .post-footer .views {
            display: flex;
            align-items: center;
            gap: 4px;
        }

        .single-view .subscribe-cta {
            text-align: center;
            margin-top: 32px;
            padding: 28px;
            background: #F5F0E8;
            border-radius: 12px;
            border: 1px solid rgba(201,168,76,0.08);
        }
        .single-view .subscribe-cta p {
            color: #8A7A6A;
            font-size: 0.9rem;
        }
        .single-view .subscribe-cta .btn {
            display: inline-block;
            margin-top: 10px;
            padding: 10px 28px;
            background: #2C1215;
            color: #C9A84C;
            border-radius: 10px;
            text-decoration: none;
            font-weight: 500;
            font-size: 0.85rem;
            transition: all 0.3s ease;
        }
        .single-view .subscribe-cta .btn:hover {
            background: #1A0A0C;
            transform: translateY(-2px);
            box-shadow: 0 4px 16px rgba(44,18,21,0.12);
        }

        /* ─── GRID VIEW ─── */
        .grid-view .main {
            max-width: 1100px;
            margin: 0 auto;
            padding: 48px 5% 60px;
        }
        
        .grid-view .main-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 32px;
            flex-wrap: wrap;
            gap: 12px;
        }
        
        .grid-view .main-header h2 {
            font-family: 'Playfair Display', serif;
            font-size: 1.6rem;
            font-weight: 600;
            color: #2C1215;
        }
        
        .grid-view .main-header h2 span {
            color: #C9A84C;
        }
        
        .grid-view .main-header .count {
            font-size: 0.8rem;
            color: #8A7A6A;
            background: #F5F0E8;
            padding: 4px 16px;
            border-radius: 20px;
        }
        
        .grid-view .grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(min(320px, 100%), 1fr));
            gap: 24px;
        }
        
        .grid-view .card {
            background: #FFFFFF;
            border-radius: 16px;
            border: 1px solid rgba(201, 168, 76, 0.06);
            overflow: hidden;
            transition: all 0.3s ease;
            box-shadow: 0 2px 12px rgba(0,0,0,0.02);
            cursor: pointer;
        }
        
        .grid-view .card:hover {
            transform: translateY(-4px);
            border-color: rgba(201,168,76,0.15);
            box-shadow: 0 8px 30px rgba(0,0,0,0.06);
        }
        
        .grid-view .card-body {
            padding: 24px 26px 26px;
        }
        
        .grid-view .card-body .date {
            font-size: 0.65rem;
            color: #8A7A6A;
            text-transform: uppercase;
            letter-spacing: 1.5px;
            font-weight: 400;
        }
        
        .grid-view .card-body h3 {
            font-family: 'Playfair Display', serif;
            font-size: 1.2rem;
            font-weight: 600;
            color: #2C1215;
            margin: 6px 0 4px;
        }
        
        .grid-view .card-body .collection-tag {
            display: inline-block;
            font-size: 0.6rem;
            font-weight: 600;
            letter-spacing: 0.5px;
            color: #C9A84C;
            background: rgba(201,168,76,0.08);
            padding: 2px 12px;
            border-radius: 20px;
            margin-bottom: 10px;
        }
        
        .grid-view .card-body .excerpt {
            color: #8A7A6A;
            font-size: 0.85rem;
            line-height: 1.7;
            font-weight: 300;
        }
        
        .grid-view .card-body .read-more {
            display: inline-flex;
            align-items: center;
            gap: 6px;
            margin-top: 14px;
            color: #C9A84C;
            text-decoration: none;
            font-size: 0.78rem;
            font-weight: 500;
            transition: all 0.2s ease;
        }
        
        .grid-view .card-body .read-more:hover {
            color: #2C1215;
            gap: 10px;
        }
        
        .grid-view .card-body .read-more svg {
            transition: transform 0.2s ease;
        }
        
        .grid-view .card-body .read-more:hover svg {
            transform: translateX(4px);
        }
        
        .grid-view .card-footer {
            padding: 14px 26px;
            border-top: 1px solid rgba(201,168,76,0.05);
            display: flex;
            justify-content: space-between;
            align-items: center;
            font-size: 0.7rem;
            color: #C2B6A8;
        }
        
        .grid-view .card-footer .views {
            display: flex;
            align-items: center;
            gap: 4px;
        }
        
        /* ─── EMPTY STATE ─── */
        .empty-state {
            text-align: center;
            padding: 60px 20px;
            background: #FFFFFF;
            border-radius: 16px;
            border: 1px solid rgba(201,168,76,0.06);
        }
        
        .empty-state .icon {
            font-size: 4rem;
            display: block;
            margin-bottom: 12px;
            opacity: 0.3;
        }
        
        .empty-state h3 {
            font-family: 'Playfair Display', serif;
            font-size: 1.4rem;
            font-weight: 600;
            color: #2C1215;
        }
        
        .empty-state p {
            color: #8A7A6A;
            font-size: 0.9rem;
            font-weight: 300;
            margin-top: 4px;
        }
        
        .empty-state .btn {
            display: inline-block;
            margin-top: 12px;
            padding: 10px 28px;
            background: #2C1215;
            color: #C9A84C;
            border-radius: 10px;
            text-decoration: none;
            font-weight: 500;
            font-size: 0.85rem;
            transition: all 0.3s ease;
        }
        .empty-state .btn:hover {
            background: #1A0A0C;
            transform: translateY(-2px);
            box-shadow: 0 4px 16px rgba(44,18,21,0.12);
        }
        
        /* ─── RESPONSIVE ─── */
        @media (max-width: 768px) {
            .banner { padding: 36px 4% 28px; }
            .banner h1 { font-size: 2rem; }
            .banner p { font-size: 0.82rem; }
            .banner::before { font-size: 80px; top: -10px; }
            
            .grid-view .main { padding: 32px 4% 40px; }
            .grid-view .main-header h2 { font-size: 1.3rem; }
            .grid-view .grid { grid-template-columns: 1fr; gap: 18px; }
            .grid-view .card-body { padding: 20px 20px 22px; }
            .grid-view .card-body h3 { font-size: 1rem; }
            
            .single-view .main { padding: 32px 4% 40px; }
            .single-view .post-card { padding: 24px 20px; }
            .single-view .post-card h2 { font-size: 1.4rem; }
            .single-view .post-card .content { font-size: 0.92rem; }
            
            .alert { padding: 14px 18px; font-size: 0.82rem; }
        }
        
        @media (max-width: 480px) {
            .banner { padding: 28px 4% 24px; }
            .banner h1 { font-size: 1.5rem; }
            .banner p { font-size: 0.75rem; }
            
            .grid-view .main { padding: 24px 4% 32px; }
            .grid-view .main-header { flex-direction: column; align-items: flex-start; gap: 6px; }
            .grid-view .main-header h2 { font-size: 1.1rem; }
            .grid-view .card-body { padding: 16px 16px 18px; }
            .grid-view .card-body h3 { font-size: 0.95rem; }
            .grid-view .card-body .excerpt { font-size: 0.78rem; }
            .grid-view .card-footer { padding: 12px 16px; font-size: 0.65rem; }
            
            .single-view .main { padding: 24px 4% 32px; }
            .single-view .post-card { padding: 18px 16px; }
            .single-view .post-card h2 { font-size: 1.1rem; }
            .single-view .post-card .content { font-size: 0.85rem; }
            .single-view .post-footer { flex-direction: column; gap: 8px; text-align: center; }
            .single-view .subscribe-cta { padding: 20px 16px; }
            
            .empty-state { padding: 40px 16px; }
            .empty-state .icon { font-size: 3rem; }
            .empty-state h3 { font-size: 1.1rem; }
            
            .alert { padding: 12px 14px; font-size: 0.75rem; gap: 10px; }
            .alert .icon { font-size: 1.1rem; }
        }
    </style>
</head>
<body>

<?php include __DIR__ . '/includes/navbar.php'; ?>

<?php if ($id > 0 && isset($post)): ?>
    <!-- ─── SINGLE POST VIEW ─── -->
    <div class="single-view">
        <div class="banner">
            <h1>✦ The Edit</h1>
            <p>Curated stories from VASTRA</p>
        </div>

        <div class="main">
            <a href="<?= url('collections.php') ?>" class="back-link">
                <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M19 12H5M12 19l-7-7 7-7"/></svg>
                Back to Collections
            </a>

            <div class="post-card">
                <div class="date"><?= date('F d, Y', strtotime($post['sent_at'])) ?></div>
                <?php if ($post['collection_name']): ?>
                    <div class="collection-tag">✦ <?= htmlspecialchars($post['collection_name']) ?></div>
                <?php endif; ?>
                <h2><?= htmlspecialchars($post['subject']) ?></h2>
                <div class="content">
                    <?= nl2br(htmlspecialchars_decode($post['content'])) ?>
                </div>
                <div class="post-footer">
                    <span class="views">👁️ <?= number_format(($post['view_count'] ?? 0) + 1) ?> views</span>
                    <span>VASTRA · The Edit</span>
                </div>
            </div>

            <div class="subscribe-cta">
                <p>✨ Love what you read? Join the inner circle.</p>
                <a href="<?= url('newsletter.php') ?>" class="btn">Subscribe to The Edit →</a>
            </div>
        </div>
    </div>

<?php else: ?>
    <!-- ─── GRID VIEW ─── -->
    <div class="grid-view">
        <div class="banner">
            <h1>The <em>Edit</em></h1>
            <p>Curated collections and stories from VASTRA</p>
        </div>

        <!-- ─── WELCOME MESSAGE ─── -->
        <?php if ($welcome_message): ?>
            <div class="welcome-wrap">
                <div class="alert alert-<?= $welcome_type ?>">
                    <span class="icon">
                        <?php if ($welcome_type === 'success'): ?>
                            ✓
                        <?php elseif ($welcome_type === 'error'): ?>
                            ✕
                        <?php else: ?>
                            ℹ
                        <?php endif; ?>
                    </span>
                    <?= htmlspecialchars($welcome_message) ?>
                </div>
            </div>
        <?php endif; ?>

        <div class="main">
            <div class="main-header">
                <h2>Latest <span>Collections</span></h2>
                <span class="count"><?= count($collections) ?> posts</span>
            </div>

            <?php if (empty($collections)): ?>
                <div class="empty-state">
                    <span class="icon">📬</span>
                    <h3>No collections yet</h3>
                    <p>Subscribe to our newsletter to be the first to know when new collections drop.</p>
                    <a href="<?= url('newsletter.php') ?>" class="btn">Subscribe Now →</a>
                </div>
            <?php else: ?>
                <div class="grid">
                    <?php foreach ($collections as $post): ?>
                        <div class="card" onclick="window.location.href='<?= url('collections.php?id=' . $post['id']) ?>'">
                            <div class="card-body">
                                <div class="date"><?= date('F d, Y', strtotime($post['sent_at'])) ?></div>
                                <?php if ($post['collection_name']): ?>
                                    <span class="collection-tag">✦ <?= htmlspecialchars($post['collection_name']) ?></span>
                                <?php endif; ?>
                                <h3><?= htmlspecialchars($post['subject']) ?></h3>
                                <p class="excerpt"><?= htmlspecialchars($post['excerpt'] ?? substr(strip_tags($post['content']), 0, 180) . '...') ?></p>
                                <a href="<?= url('collections.php?id=' . $post['id']) ?>" class="read-more">
                                    Read More
                                    <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                        <path d="M5 12h14M12 5l7 7-7 7"/>
                                    </svg>
                                </a>
                            </div>
                            <div class="card-footer">
                                <span class="views">👁️ <?= number_format($post['view_count'] ?? 0) ?> views</span>
                                <span>✦ VASTRA</span>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </div>
    </div>
<?php endif; ?>

<?php include __DIR__ . '/includes/footer.php'; ?>

</body>
</html>