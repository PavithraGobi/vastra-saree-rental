<?php
require_once 'config/db.php';
require_once 'includes/auth.php';
requireLogin();

$userId   = $_SESSION['user_id'];
$userName = $_SESSION['name'] ?? 'Guest';
$userPhone = $_SESSION['phone'] ?? '';

try {
    $rentalStmt = $pdo->prepare("SELECT COUNT(*) FROM rentals WHERE user_id = ?");
    $rentalStmt->execute([$userId]);
    $rentalCount = (int)$rentalStmt->fetchColumn();

    $activeStmt = $pdo->prepare("SELECT COUNT(*) FROM rentals WHERE user_id = ? AND status IN ('active','confirmed','approved')");
    $activeStmt->execute([$userId]);
    $activeCount = (int)$activeStmt->fetchColumn();

    $wishStmt = $pdo->prepare("SELECT COUNT(*) FROM wishlist WHERE user_id = ?");
    $wishStmt->execute([$userId]);
    $wishCount = (int)$wishStmt->fetchColumn();

    $cartStmt = $pdo->prepare("SELECT COUNT(*) FROM cart WHERE user_id = ?");
    $cartStmt->execute([$userId]);
    $cartCount = (int)$cartStmt->fetchColumn();

    $msgStmt = $pdo->prepare("SELECT COUNT(*) FROM contact_messages WHERE user_id = ? AND is_read = 0");
    $msgStmt->execute([$userId]);
    $msgCount = (int)$msgStmt->fetchColumn();

    $userStmt = $pdo->prepare("SELECT email, created_at FROM users WHERE id = ?");
    $userStmt->execute([$userId]);
    $userRow     = $userStmt->fetch();
    $userEmail   = $userRow['email'] ?? '';
    $memberSince = $userRow['created_at'] ? date('M Y', strtotime($userRow['created_at'])) : '';
} catch (Exception $e) {
    $rentalCount = $activeCount = $wishCount = $cartCount = $msgCount = 0;
    $userEmail = $memberSince = '';
}

// Initials
$nameParts = explode(' ', trim($userName));
$initials   = strtoupper(substr($nameParts[0], 0, 1));
if (count($nameParts) > 1) $initials .= strtoupper(substr(end($nameParts), 0, 1));
$firstName  = $nameParts[0];
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>My Account — VASTRA™</title>
    <link rel="icon" type="image/svg+xml" href="/vastra/assets/favicon.svg">
    <link href="https://fonts.googleapis.com/css2?family=Playfair+Display:ital,wght@0,400;0,500;0,600;0,700;1,400&family=DM+Sans:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="/vastra/css/style.css">
    <style>
        * { margin:0; padding:0; box-sizing:border-box; }
        body { background:#F7F4F1; font-family:'DM Sans',sans-serif; }

        /* ── Hero ── */
        .acct-hero {
            background: linear-gradient(135deg, #1a0a0e 0%, #3E1420 55%, #6B1F2A 100%);
            padding: 52px 5% 64px;
            position: relative;
            overflow: hidden;
        }
        .acct-hero::before {
            content: '';
            position: absolute;
            inset: 0;
            background: url("data:image/svg+xml,%3Csvg width='60' height='60' viewBox='0 0 60 60' xmlns='http://www.w3.org/2000/svg'%3E%3Cg fill='none' fill-rule='evenodd'%3E%3Cg fill='%23C9A84C' fill-opacity='0.04'%3E%3Cpath d='M36 34v-4h-2v4h-4v2h4v4h2v-4h4v-2h-4zm0-30V0h-2v4h-4v2h4v4h2V6h4V4h-4zM6 34v-4H4v4H0v2h4v4h2v-4h4v-2H6zM6 4V0H4v4H0v2h4v4h2V6h4V4H6z'/%3E%3C/g%3E%3C/g%3E%3C/svg%3E");
        }
        .acct-hero::after {
            content: '✦';
            position: absolute; right: 6%; top: 50%;
            transform: translateY(-50%);
            font-size: 180px;
            color: rgba(201,168,76,0.06);
            pointer-events: none;
        }
        .acct-hero-inner {
            max-width: 960px;
            margin: 0 auto;
            display: flex;
            align-items: center;
            gap: 24px;
            position: relative;
            z-index: 1;
        }
        .acct-avatar {
            width: 78px; height: 78px;
            border-radius: 50%;
            background: linear-gradient(135deg, #C9A84C 0%, #8a6020 100%);
            display: flex; align-items: center; justify-content: center;
            font-family: 'Playfair Display', serif;
            font-size: 28px; font-weight: 600; color: #fff;
            flex-shrink: 0;
            border: 2.5px solid rgba(201,168,76,0.5);
            box-shadow: 0 4px 20px rgba(0,0,0,0.3);
        }
        .acct-hero-info { flex: 1; }
        .acct-hero-info h1 {
            font-family: 'Playfair Display', serif;
            font-size: 28px; font-weight: 500; color: #fff;
            margin-bottom: 4px;
        }
        .acct-hero-info .hero-sub {
            font-size: 13px; color: rgba(255,255,255,0.5);
        }
        .acct-hero-info .hero-member {
            display: inline-flex; align-items: center; gap: 5px;
            margin-top: 10px;
            font-size: 10px; letter-spacing: 1.5px; text-transform: uppercase;
            color: #C9A84C;
            background: rgba(201,168,76,0.12);
            padding: 4px 12px; border-radius: 20px;
            border: 1px solid rgba(201,168,76,0.25);
        }
        .acct-browse-btn {
            flex-shrink: 0;
            display: inline-flex; align-items: center; gap: 8px;
            padding: 11px 24px;
            background: rgba(255,255,255,0.08);
            border: 1px solid rgba(255,255,255,0.2);
            color: rgba(255,255,255,0.85);
            font-size: 11px; font-weight: 500; letter-spacing: 1px;
            text-transform: uppercase; text-decoration: none;
            transition: all 0.2s;
        }
        .acct-browse-btn:hover {
            background: rgba(201,168,76,0.2);
            border-color: #C9A84C;
            color: #C9A84C;
        }

        /* ── Stats card strip ── */
        .acct-stats-wrap {
            max-width: 960px;
            margin: -28px auto 0;
            padding: 0 5%;
            position: relative;
            z-index: 2;
        }
        .acct-stats {
            background: #fff;
            display: grid;
            grid-template-columns: repeat(4, 1fr);
            box-shadow: 0 8px 32px rgba(0,0,0,0.08);
        }
        .stat-card {
            padding: 22px 20px;
            text-align: center;
            border-right: 1px solid #F0EDE8;
            position: relative;
        }
        .stat-card:last-child { border-right: none; }
        .stat-card::before {
            content: '';
            position: absolute;
            bottom: 0; left: 50%;
            transform: translateX(-50%) scaleX(0);
            width: 40px; height: 2px;
            background: #C9A84C;
            transition: transform 0.25s;
        }
        .stat-card:hover::before { transform: translateX(-50%) scaleX(1); }
        .stat-num {
            font-family: 'Playfair Display', serif;
            font-size: 30px; font-weight: 600;
            color: #6B1F2A; line-height: 1;
            margin-bottom: 5px;
        }
        .stat-label {
            font-size: 10px; color: #AAA;
            letter-spacing: 1px; text-transform: uppercase;
        }
        .stat-active {
            font-size: 10px; color: #276749;
            background: #EFF7F2;
            padding: 2px 8px; border-radius: 10px;
            margin-top: 4px; display: inline-block;
        }

        /* ── Main layout ── */
        .acct-body {
            max-width: 960px;
            margin: 0 auto;
            padding: 36px 5% 72px;
        }
        .section-label {
            font-size: 9px; letter-spacing: 3px;
            text-transform: uppercase; color: #BBB;
            margin-bottom: 14px; font-weight: 500;
        }

        /* ── Tiles ── */
        .tiles-grid {
            display: grid;
            grid-template-columns: repeat(3, 1fr);
            gap: 12px;
            margin-bottom: 32px;
        }
        .acct-tile {
            background: #fff;
            border: 1px solid #EEE;
            padding: 22px 20px 18px;
            text-decoration: none;
            display: flex;
            flex-direction: column;
            gap: 0;
            transition: all 0.22s ease;
            position: relative;
            overflow: hidden;
        }
        .acct-tile::after {
            content: '';
            position: absolute;
            left: 0; bottom: 0;
            width: 0; height: 2px;
            background: linear-gradient(90deg, #6B1F2A, #C9A84C);
            transition: width 0.3s ease;
        }
        .acct-tile:hover {
            border-color: #E8D9C8;
            box-shadow: 0 6px 24px rgba(0,0,0,0.06);
            transform: translateY(-2px);
        }
        .acct-tile:hover::after { width: 100%; }

        .tile-top {
            display: flex;
            justify-content: space-between;
            align-items: flex-start;
            margin-bottom: 16px;
        }
        .tile-ico {
            width: 42px; height: 42px;
            border-radius: 10px;
            display: flex; align-items: center; justify-content: center;
        }
        .tile-badge-pill {
            font-size: 10px; font-weight: 600;
            padding: 3px 8px; border-radius: 10px;
            background: #6B1F2A; color: #fff;
        }
        .tile-badge-green {
            background: #276749; color: #fff;
        }
        .tile-name {
            font-family: 'Playfair Display', serif;
            font-size: 15px; font-weight: 500;
            color: #1A1A1A; margin-bottom: 3px;
        }
        .tile-desc {
            font-size: 11px; color: #AAA;
        }
        .tile-arr {
            position: absolute;
            bottom: 16px; right: 18px;
            font-size: 16px; color: #DDD;
            transition: color 0.2s, transform 0.2s;
        }
        .acct-tile:hover .tile-arr { color: #C9A84C; transform: translateX(3px); }

        /* icon bg colours */
        .ic-maroon { background: #FDF0F2; }
        .ic-gold    { background: #FDF8EE; }
        .ic-green   { background: #EFF7F2; }
        .ic-blue    { background: #EEF3FD; }
        .ic-purple  { background: #F3EEFF; }
        .ic-slate   { background: #F4F5F7; }

        /* ── Logout row ── */
        .acct-logout {
            display: flex; align-items: center; gap: 10px;
            padding: 15px 20px;
            background: #fff; border: 1px solid #EEE;
            color: #C53030; text-decoration: none;
            font-size: 13px; font-weight: 500;
            transition: background 0.2s, border-color 0.2s;
            width: 100%;
        }
        .acct-logout:hover { background: #FFF5F5; border-color: #FDCFCF; }

        /* ── Responsive ── */
        @media (max-width: 680px) {
            .tiles-grid { grid-template-columns: repeat(2, 1fr); gap: 10px; }
            .acct-stats  { grid-template-columns: repeat(2, 1fr); }
            .stat-card:nth-child(2) { border-right: none; }
            .stat-card:nth-child(3) { border-top: 1px solid #F0EDE8; }
            .acct-hero-inner { flex-wrap: wrap; }
            .acct-browse-btn { display: none; }
            .acct-hero-info h1 { font-size: 22px; }
        }
        @media (max-width: 420px) {
            .tiles-grid { grid-template-columns: 1fr; }
        }
    </style>
</head>
<body>

<?php include 'includes/navbar.php'; ?>

<!-- Hero -->
<div class="acct-hero">
    <div class="acct-hero-inner">
        <div class="acct-avatar"><?= htmlspecialchars($initials) ?></div>
        <div class="acct-hero-info">
            <h1>Hello, <?= htmlspecialchars($firstName) ?> 👋</h1>
            <div class="hero-sub">
                <?= htmlspecialchars($userEmail) ?>
                <?php if ($userPhone): ?> &nbsp;·&nbsp; <?= htmlspecialchars($userPhone) ?><?php endif; ?>
            </div>
            <?php if ($memberSince): ?>
            <div class="hero-member">✦ Member since <?= $memberSince ?></div>
            <?php endif; ?>
        </div>
        <a href="/vastra/browse.php" class="acct-browse-btn">
            <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="3" y="3" width="7" height="7"/><rect x="14" y="3" width="7" height="7"/><rect x="14" y="14" width="7" height="7"/><rect x="3" y="14" width="7" height="7"/></svg>
            Browse Sarees
        </a>
    </div>
</div>

<!-- Stats -->
<div class="acct-stats-wrap">
    <div class="acct-stats">
        <div class="stat-card">
            <div class="stat-num"><?= $rentalCount ?></div>
            <div class="stat-label">Total Orders</div>
            <?php if ($activeCount > 0): ?>
            <div class="stat-active">↑ <?= $activeCount ?> active</div>
            <?php endif; ?>
        </div>
        <div class="stat-card">
            <div class="stat-num"><?= $wishCount ?></div>
            <div class="stat-label">Wishlisted</div>
        </div>
        <div class="stat-card">
            <div class="stat-num"><?= $cartCount ?></div>
            <div class="stat-label">In Bag</div>
        </div>
        <div class="stat-card">
            <div class="stat-num"><?= $msgCount > 0 ? $msgCount : '—' ?></div>
            <div class="stat-label">New Messages</div>
        </div>
    </div>
</div>

<!-- Tiles -->
<div class="acct-body">

    <div class="section-label" style="margin-top:8px;">My Activity</div>
    <div class="tiles-grid">

        <a href="/vastra/my-rentals.php" class="acct-tile">
            <div class="tile-top">
                <div class="tile-ico ic-maroon">
                    <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="#6B1F2A" stroke-width="1.8"><rect x="2" y="3" width="20" height="14" rx="2"/><path d="M8 21h8M12 17v4"/></svg>
                </div>
                <?php if ($rentalCount > 0): ?>
                <span class="tile-badge-pill"><?= $rentalCount ?></span>
                <?php endif; ?>
            </div>
            <div class="tile-name">My Orders</div>
            <div class="tile-desc">View all rentals &amp; history</div>
            <span class="tile-arr">→</span>
        </a>

        <a href="/vastra/order-tracking.php" class="acct-tile">
            <div class="tile-top">
                <div class="tile-ico ic-blue">
                    <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="#2563EB" stroke-width="1.8"><circle cx="12" cy="12" r="10"/><polyline points="12 6 12 12 16 14"/></svg>
                </div>
                <?php if ($activeCount > 0): ?>
                <span class="tile-badge-pill tile-badge-green"><?= $activeCount ?> live</span>
                <?php endif; ?>
            </div>
            <div class="tile-name">Track Order</div>
            <div class="tile-desc">Live rental status</div>
            <span class="tile-arr">→</span>
        </a>

        <a href="/vastra/wishlist.php" class="acct-tile">
            <div class="tile-top">
                <div class="tile-ico ic-gold">
                    <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="#C9A84C" stroke-width="1.8"><path d="M20.84 4.61a5.5 5.5 0 00-7.78 0L12 5.67l-1.06-1.06a5.5 5.5 0 00-7.78 7.78l1.06 1.06L12 21.23l7.78-7.78 1.06-1.06a5.5 5.5 0 000-7.78z"/></svg>
                </div>
                <?php if ($wishCount > 0): ?>
                <span class="tile-badge-pill"><?= $wishCount ?></span>
                <?php endif; ?>
            </div>
            <div class="tile-name">Wishlist</div>
            <div class="tile-desc">Your saved pieces</div>
            <span class="tile-arr">→</span>
        </a>

        <a href="/vastra/cart.php" class="acct-tile">
            <div class="tile-top">
                <div class="tile-ico ic-green">
                    <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="#276749" stroke-width="1.8"><circle cx="9" cy="21" r="1"/><circle cx="20" cy="21" r="1"/><path d="M1 1h4l2.68 13.39a2 2 0 002 1.61h9.72a2 2 0 002-1.61L23 6H6"/></svg>
                </div>
                <?php if ($cartCount > 0): ?>
                <span class="tile-badge-pill tile-badge-green"><?= $cartCount ?></span>
                <?php endif; ?>
            </div>
            <div class="tile-name">My Bag</div>
            <div class="tile-desc">Items ready to book</div>
            <span class="tile-arr">→</span>
        </a>

        <a href="/vastra/return-request.php" class="acct-tile">
            <div class="tile-top">
                <div class="tile-ico ic-purple">
                    <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="#7C3AED" stroke-width="1.8"><polyline points="1 4 1 10 7 10"/><path d="M3.51 15a9 9 0 102.13-9.36L1 10"/></svg>
                </div>
            </div>
            <div class="tile-name">Return Request</div>
            <div class="tile-desc">Initiate a return</div>
            <span class="tile-arr">→</span>
        </a>

        <a href="/vastra/my-messages.php" class="acct-tile">
            <div class="tile-top">
                <div class="tile-ico ic-slate">
                    <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="#555" stroke-width="1.8"><path d="M21 15a2 2 0 01-2 2H7l-4 4V5a2 2 0 012-2h14a2 2 0 012 2z"/></svg>
                </div>
                <?php if ($msgCount > 0): ?>
                <span class="tile-badge-pill"><?= $msgCount ?></span>
                <?php endif; ?>
            </div>
            <div class="tile-name">Messages</div>
            <div class="tile-desc">Support &amp; replies</div>
            <span class="tile-arr">→</span>
        </a>

    </div>

    <div class="section-label">Help &amp; Explore</div>
    <div class="tiles-grid">

        <a href="/vastra/how-it-works.php" class="acct-tile">
            <div class="tile-top">
                <div class="tile-ico ic-gold">
                    <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="#C9A84C" stroke-width="1.8"><circle cx="12" cy="12" r="10"/><path d="M9.09 9a3 3 0 015.83 1c0 2-3 3-3 3"/><line x1="12" y1="17" x2="12.01" y2="17"/></svg>
                </div>
            </div>
            <div class="tile-name">How It Works</div>
            <div class="tile-desc">Rental guide &amp; process</div>
            <span class="tile-arr">→</span>
        </a>

        <a href="/vastra/faq.php" class="acct-tile">
            <div class="tile-top">
                <div class="tile-ico ic-blue">
                    <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="#2563EB" stroke-width="1.8"><path d="M14 2H6a2 2 0 00-2 2v16a2 2 0 002 2h12a2 2 0 002-2V8z"/><polyline points="14 2 14 8 20 8"/><line x1="16" y1="13" x2="8" y2="13"/><line x1="16" y1="17" x2="8" y2="17"/></svg>
                </div>
            </div>
            <div class="tile-name">FAQ</div>
            <div class="tile-desc">Common questions answered</div>
            <span class="tile-arr">→</span>
        </a>

        <a href="/vastra/showrooms.php" class="acct-tile">
            <div class="tile-top">
                <div class="tile-ico ic-green">
                    <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="#276749" stroke-width="1.8"><path d="M21 10c0 7-9 13-9 13s-9-6-9-13a9 9 0 0118 0z"/><circle cx="12" cy="10" r="3"/></svg>
                </div>
            </div>
            <div class="tile-name">Store Locator</div>
            <div class="tile-desc">Find pickup points</div>
            <span class="tile-arr">→</span>
        </a>

        <a href="/vastra/contact.php" class="acct-tile">
            <div class="tile-top">
                <div class="tile-ico ic-maroon">
                    <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="#6B1F2A" stroke-width="1.8"><path d="M22 16.92v3a2 2 0 01-2.18 2 19.79 19.79 0 01-8.63-3.07A19.5 19.5 0 013.07 8.63a19.79 19.79 0 01-3.07-8.63A2 2 0 012 .82h3a2 2 0 012 1.72c.127.96.361 1.903.7 2.81a2 2 0 01-.45 2.11L6.09 8.91a16 16 0 006 6l1.27-1.27a2 2 0 012.11-.45c.907.339 1.85.573 2.81.7A2 2 0 0122 16.92z"/></svg>
                </div>
            </div>
            <div class="tile-name">Contact Us</div>
            <div class="tile-desc">Get help from our team</div>
            <span class="tile-arr">→</span>
        </a>

        <a href="/vastra/about.php" class="acct-tile">
            <div class="tile-top">
                <div class="tile-ico ic-slate">
                    <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="#555" stroke-width="1.8"><circle cx="12" cy="12" r="10"/><line x1="12" y1="16" x2="12" y2="12"/><line x1="12" y1="8" x2="12.01" y2="8"/></svg>
                </div>
            </div>
            <div class="tile-name">About VASTRA</div>
            <div class="tile-desc">Our story &amp; mission</div>
            <span class="tile-arr">→</span>
        </a>

        <a href="/vastra/browse.php" class="acct-tile">
            <div class="tile-top">
                <div class="tile-ico ic-purple">
                    <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="#7C3AED" stroke-width="1.8"><rect x="3" y="3" width="7" height="7"/><rect x="14" y="3" width="7" height="7"/><rect x="14" y="14" width="7" height="7"/><rect x="3" y="14" width="7" height="7"/></svg>
                </div>
            </div>
            <div class="tile-name">Browse Sarees</div>
            <div class="tile-desc">Full collection</div>
            <span class="tile-arr">→</span>
        </a>

    </div>

    <a href="/vastra/logout.php" class="acct-logout">
        <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M9 21H5a2 2 0 01-2-2V5a2 2 0 012-2h4"/><polyline points="16 17 21 12 16 7"/><line x1="21" y1="12" x2="9" y2="12"/></svg>
        Logout
    </a>

</div>

<?php include 'includes/footer.php'; ?>
</body>
</html>
