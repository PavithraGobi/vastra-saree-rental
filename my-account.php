<?php
require_once 'config/db.php';
require_once 'includes/auth.php';
require_once 'includes/csrf.php';
requireLogin();

$userId   = $_SESSION['user_id'];
$userName = $_SESSION['name'] ?? 'Guest';
$userPhone = $_SESSION['phone'] ?? '';

$profileError   = '';
$profileSuccess = '';
$passwordError   = '';
$passwordSuccess = '';
$openModalTab    = ''; // 'profile' or 'password' — set if a submit needs to reopen the modal

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_profile'])) {
    csrfVerify();
    $openModalTab = 'profile';

    $newName  = trim($_POST['name'] ?? '');
    $newPhone = trim($_POST['phone'] ?? '');

    if ($newName === '') {
        $profileError = 'Name cannot be empty.';
    } elseif (strlen($newName) > 100) {
        $profileError = 'Name is too long.';
    } elseif ($newPhone !== '' && !preg_match('/^[0-9+\-\s]{7,15}$/', $newPhone)) {
        $profileError = 'Enter a valid phone number.';
    } else {
        try {
            $upd = $pdo->prepare("UPDATE users SET name = ?, phone = ? WHERE id = ?");
            $upd->execute([$newName, $newPhone, $userId]);

            // Keep the session and this page's render in sync immediately
            $_SESSION['name']  = $newName;
            $_SESSION['phone'] = $newPhone;
            $userName  = $newName;
            $userPhone = $newPhone;

            $profileSuccess = 'Profile updated successfully.';
        } catch (Exception $e) {
            $profileError = 'Something went wrong. Please try again.';
        }
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_password'])) {
    csrfVerify();
    $openModalTab = 'password';

    $currentPassword = $_POST['current_password'] ?? '';
    $newPassword     = $_POST['new_password'] ?? '';
    $confirmPassword = $_POST['confirm_password'] ?? '';

    if ($currentPassword === '' || $newPassword === '' || $confirmPassword === '') {
        $passwordError = 'Please fill in all password fields.';
    } elseif (strlen($newPassword) < 8) {
        $passwordError = 'New password must be at least 8 characters.';
    } elseif ($newPassword !== $confirmPassword) {
        $passwordError = 'New password and confirmation do not match.';
    } else {
        try {
            $pwStmt = $pdo->prepare("SELECT password FROM users WHERE id = ?");
            $pwStmt->execute([$userId]);
            $row = $pwStmt->fetch();

            if (!$row || !password_verify($currentPassword, $row['password'])) {
                $passwordError = 'Current password is incorrect.';
            } else {
                $hashed = password_hash($newPassword, PASSWORD_DEFAULT);
                $upd = $pdo->prepare("UPDATE users SET password = ? WHERE id = ?");
                $upd->execute([$hashed, $userId]);
                $passwordSuccess = 'Password updated successfully.';
            }
        } catch (Exception $e) {
            $passwordError = 'Something went wrong. Please try again.';
        }
    }
}

try {
    $uid = (int)$userId;
    $statsStmt = $pdo->prepare("
        SELECT
            (SELECT COUNT(*) FROM rentals WHERE user_id = ?) AS rental_count,
            (SELECT COUNT(*) FROM rentals WHERE user_id = ? AND status IN ('active','confirmed','approved')) AS active_count,
            (SELECT COUNT(*) FROM wishlist WHERE user_id = ?) AS wish_count,
            (SELECT COUNT(*) FROM cart WHERE user_id = ?) AS cart_count,
            (SELECT COUNT(*) FROM contact_messages WHERE user_id = ? AND is_read = 0) AS msg_count
    ");
    $statsStmt->execute([$uid, $uid, $uid, $uid, $uid]);
    $stats = $statsStmt->fetch();
    $rentalCount = (int)($stats['rental_count'] ?? 0);
    $activeCount = (int)($stats['active_count'] ?? 0);
    $wishCount   = (int)($stats['wish_count'] ?? 0);
    $cartCount   = (int)($stats['cart_count'] ?? 0);
    $msgCount    = (int)($stats['msg_count'] ?? 0);

    $userStmt = $pdo->prepare("SELECT email, created_at FROM users WHERE id = ?");
    $userStmt->execute([$userId]);
    $userRow     = $userStmt->fetch();
    $userEmail   = $userRow['email'] ?? '';
    $memberSince = $userRow['created_at'] ? date('M Y', strtotime($userRow['created_at'])) : '';

    $trackUrl = url('my-rentals.php');
    if ($rentalCount > 0) {
        $trackStmt = $pdo->prepare("SELECT id FROM rentals WHERE user_id = ? ORDER BY created_at DESC LIMIT 1");
        $trackStmt->execute([$userId]);
        $latestRentalId = (int)($trackStmt->fetchColumn() ?? 0);
        if ($latestRentalId) {
            $trackUrl = url('order-tracking.php?id=') . $latestRentalId;
        }
    }
} catch (Exception $e) {
    $rentalCount = $activeCount = $wishCount = $cartCount = $msgCount = 0;
    $userEmail = $memberSince = '';
    $trackUrl = url('my-rentals.php');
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
    <link rel="icon" type="image/svg+xml" href="<?= asset("favicon.svg") ?>">
    <link href="https://fonts.googleapis.com/css2?family=Playfair+Display:ital,wght@0,400;0,500;0,600;0,700;1,400&family=DM+Sans:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="<?= url("css/style.css") ?>">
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

        /* ── Edit Profile modal ── */
        .modal-box.edit-profile {
            max-width: 460px;
            text-align: left;
            padding: 0;
            overflow: hidden;
        }
        .ep-header {
            background: linear-gradient(120deg, #3E1420, #6B1F2A);
            padding: 26px 28px 20px;
            color: #fff;
        }
        .ep-header h2 {
            font-family: 'Playfair Display', serif;
            font-size: 20px; font-weight: 600;
            color: #fff; margin-bottom: 0;
        }
        .ep-tabs {
            display: flex;
            border-bottom: 1px solid #EEE;
        }
        .ep-tab {
            flex: 1;
            text-align: center;
            padding: 13px 0;
            font-size: 12px; font-weight: 600;
            letter-spacing: 0.5px;
            color: #AAA;
            cursor: pointer;
            background: none;
            border: none;
            border-bottom: 2px solid transparent;
            transition: all 0.2s;
        }
        .ep-tab.active {
            color: #6B1F2A;
            border-bottom-color: #C9A84C;
        }
        .ep-panel { display: none; padding: 24px 28px 28px; }
        .ep-panel.active { display: block; }
        .ep-field { margin-bottom: 16px; }
        .ep-field label {
            display: block;
            font-size: 11px; font-weight: 600;
            color: #777; letter-spacing: 0.5px;
            text-transform: uppercase;
            margin-bottom: 6px;
        }
        .ep-field input {
            width: 100%;
            padding: 11px 14px;
            border: 1px solid #E0E0E0;
            font-size: 14px;
            font-family: 'DM Sans', sans-serif;
        }
        .ep-field.password-field {
            position: relative;
        }
        .ep-field.password-field input {
            padding-right: 72px;
        }
        .ep-field input:focus { outline: none; border-color: #C9A84C; }
        .ep-field input:disabled { background: #F7F4F1; color: #999; }
        .ep-hint { font-size: 11px; color: #AAA; margin-top: 5px; }
        .ep-submit {
            width: 100%;
            padding: 13px;
            background: #6B1F2A;
            color: #fff; border: none;
            font-size: 12px; font-weight: 600;
            letter-spacing: 1px; text-transform: uppercase;
            cursor: pointer;
            transition: background 0.2s;
        }
        .ep-submit:hover { background: #4f1620; }
        .ep-msg {
            padding: 10px 14px;
            border-radius: 4px;
            font-size: 12px;
            margin-bottom: 16px;
        }
        .ep-msg.error   { background: #FFF5F5; color: #C53030; border: 1px solid #FDCFCF; }
        .ep-msg.success { background: #EFF7F2; color: #276749; border: 1px solid #C8E6CF; }
        .ep-close {
            position: absolute;
            top: 16px; right: 18px;
            background: none; border: none;
            color: rgba(255,255,255,0.8);
            font-size: 22px; line-height: 1;
            cursor: pointer;
        }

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
        <a href="<?= url("browse.php") ?>" class="acct-browse-btn">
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

        <a href="javascript:void(0)" class="acct-tile" onclick="openEditProfile('<?= $openModalTab === 'password' ? 'password' : 'profile' ?>')">
            <div class="tile-top">
                <div class="tile-ico ic-gold">
                    <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="#C9A84C" stroke-width="1.8"><path d="M11 4H4a2 2 0 00-2 2v14a2 2 0 002 2h14a2 2 0 002-2v-7"/><path d="M18.5 2.5a2.121 2.121 0 113 3L12 15l-4 1 1-4 9.5-9.5z"/></svg>
                </div>
            </div>
            <div class="tile-name">Edit Profile</div>
            <div class="tile-desc">Update info &amp; password</div>
            <span class="tile-arr">→</span>
        </a>

        <a href="<?= url("my-rentals.php") ?>" class="acct-tile">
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

        <a href="<?= htmlspecialchars($trackUrl, ENT_QUOTES, 'UTF-8') ?>" class="acct-tile">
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

        <a href="<?= url("wishlist.php") ?>" class="acct-tile">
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

        <a href="<?= url("cart.php") ?>" class="acct-tile">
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

        <a href="<?= url("return-request.php") ?>" class="acct-tile">
            <div class="tile-top">
                <div class="tile-ico ic-purple">
                    <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="#7C3AED" stroke-width="1.8"><polyline points="1 4 1 10 7 10"/><path d="M3.51 15a9 9 0 102.13-9.36L1 10"/></svg>
                </div>
            </div>
            <div class="tile-name">Return Request</div>
            <div class="tile-desc">Initiate a return</div>
            <span class="tile-arr">→</span>
        </a>

        

    </div>

    <div class="section-label">Help &amp; Explore</div>
    <div class="tiles-grid">

        <a href="<?= url("how-it-works.php") ?>" class="acct-tile">
            <div class="tile-top">
                <div class="tile-ico ic-gold">
                    <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="#C9A84C" stroke-width="1.8"><circle cx="12" cy="12" r="10"/><path d="M9.09 9a3 3 0 015.83 1c0 2-3 3-3 3"/><line x1="12" y1="17" x2="12.01" y2="17"/></svg>
                </div>
            </div>
            <div class="tile-name">How It Works</div>
            <div class="tile-desc">Rental guide &amp; process</div>
            <span class="tile-arr">→</span>
        </a>

        <a href="<?= url("faq.php") ?>" class="acct-tile">
            <div class="tile-top">
                <div class="tile-ico ic-blue">
                    <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="#2563EB" stroke-width="1.8"><path d="M14 2H6a2 2 0 00-2 2v16a2 2 0 002 2h12a2 2 0 002-2V8z"/><polyline points="14 2 14 8 20 8"/><line x1="16" y1="13" x2="8" y2="13"/><line x1="16" y1="17" x2="8" y2="17"/></svg>
                </div>
            </div>
            <div class="tile-name">FAQ</div>
            <div class="tile-desc">Common questions answered</div>
            <span class="tile-arr">→</span>
        </a>

        <a href="<?= url("showrooms.php") ?>" class="acct-tile">
            <div class="tile-top">
                <div class="tile-ico ic-green">
                    <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="#276749" stroke-width="1.8"><path d="M21 10c0 7-9 13-9 13s-9-6-9-13a9 9 0 0118 0z"/><circle cx="12" cy="10" r="3"/></svg>
                </div>
            </div>
            <div class="tile-name">Store Locator</div>
            <div class="tile-desc">Find pickup points</div>
            <span class="tile-arr">→</span>
        </a>

        <a href="<?= url("contact.php") ?>" class="acct-tile">
            <div class="tile-top">
                <div class="tile-ico ic-maroon">
                    <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="#6B1F2A" stroke-width="1.8"><path d="M22 16.92v3a2 2 0 01-2.18 2 19.79 19.79 0 01-8.63-3.07A19.5 19.5 0 013.07 8.63a19.79 19.79 0 01-3.07-8.63A2 2 0 012 .82h3a2 2 0 012 1.72c.127.96.361 1.903.7 2.81a2 2 0 01-.45 2.11L6.09 8.91a16 16 0 006 6l1.27-1.27a2 2 0 012.11-.45c.907.339 1.85.573 2.81.7A2 2 0 0122 16.92z"/></svg>
                </div>
            </div>
            <div class="tile-name">Contact Us</div>
            <div class="tile-desc">Get help from our team</div>
            <span class="tile-arr">→</span>
        </a>

        <a href="<?= url("about.php") ?>" class="acct-tile">
            <div class="tile-top">
                <div class="tile-ico ic-slate">
                    <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="#555" stroke-width="1.8"><circle cx="12" cy="12" r="10"/><line x1="12" y1="16" x2="12" y2="12"/><line x1="12" y1="8" x2="12.01" y2="8"/></svg>
                </div>
            </div>
            <div class="tile-name">About VASTRA</div>
            <div class="tile-desc">Our story &amp; mission</div>
            <span class="tile-arr">→</span>
        </a>

        <a href="<?= url("browse.php") ?>" class="acct-tile">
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

    <a href="<?= url("logout.php") ?>" class="acct-logout">
        <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M9 21H5a2 2 0 01-2-2V5a2 2 0 012-2h4"/><polyline points="16 17 21 12 16 7"/><line x1="21" y1="12" x2="9" y2="12"/></svg>
        Logout
    </a>

</div>

<!-- Edit Profile Modal -->
<div class="modal-backdrop" id="editProfileModal">
    <div class="modal-box edit-profile">
        <div class="ep-header">
            <button class="ep-close" onclick="closeEditProfile()" aria-label="Close">&times;</button>
            <h2>Edit Profile</h2>
        </div>
        <div class="ep-tabs">
            <button type="button" class="ep-tab" id="epTabProfile" onclick="switchEpTab('profile')">Profile Info</button>
            <button type="button" class="ep-tab" id="epTabPassword" onclick="switchEpTab('password')">Change Password</button>
        </div>

        <div class="ep-panel" id="epPanelProfile">
            <?php if ($profileError): ?>
                <div class="ep-msg error"><?= htmlspecialchars($profileError) ?></div>
            <?php elseif ($profileSuccess): ?>
                <div class="ep-msg success"><?= htmlspecialchars($profileSuccess) ?></div>
            <?php endif; ?>
            <form method="POST" action="<?= url("my-account.php") ?>">
                <?php csrfField(); ?>
                <input type="hidden" name="update_profile" value="1">
                <div class="ep-field">
                    <label for="epName">Full Name</label>
                    <input type="text" id="epName" name="name" value="<?= htmlspecialchars($userName) ?>" required maxlength="100">
                </div>
                <div class="ep-field">
                    <label for="epPhone">Phone Number</label>
                    <input type="text" id="epPhone" name="phone" value="<?= htmlspecialchars($userPhone) ?>" placeholder="e.g. 9876543210">
                </div>
                <div class="ep-field">
                    <label for="epEmail">Email Address</label>
                    <input type="email" id="epEmail" value="<?= htmlspecialchars($userEmail) ?>" disabled>
                    <div class="ep-hint">Email can't be changed here. Contact support if needed.</div>
                </div>
                <button type="submit" class="ep-submit">Save Changes</button>
            </form>
        </div>

        <div class="ep-panel" id="epPanelPassword">
            <?php if ($passwordError): ?>
                <div class="ep-msg error"><?= htmlspecialchars($passwordError) ?></div>
            <?php elseif ($passwordSuccess): ?>
                <div class="ep-msg success"><?= htmlspecialchars($passwordSuccess) ?></div>
            <?php endif; ?>
            <form method="POST" action="<?= url("my-account.php") ?>">
                <?php csrfField(); ?>
                <input type="hidden" name="update_password" value="1">
                <div class="ep-field password-field">
                    <label for="epCurrentPw">Current Password</label>
                    <input type="password" id="epCurrentPw" name="current_password" required autocomplete="current-password">
                    <button type="button" class="password-toggle" data-target="epCurrentPw" onclick="togglePassword('epCurrentPw')">Show</button>
                </div>
                <div class="ep-field password-field">
                    <label for="epNewPw">New Password</label>
                    <input type="password" id="epNewPw" name="new_password" required minlength="8" autocomplete="new-password">
                    <button type="button" class="password-toggle" data-target="epNewPw" onclick="togglePassword('epNewPw')">Show</button>
                    <div class="ep-hint">At least 8 characters.</div>
                </div>
                <div class="ep-field password-field">
                    <label for="epConfirmPw">Confirm New Password</label>
                    <input type="password" id="epConfirmPw" name="confirm_password" required minlength="8" autocomplete="new-password">
                    <button type="button" class="password-toggle" data-target="epConfirmPw" onclick="togglePassword('epConfirmPw')">Show</button>
                </div>
                <button type="submit" class="ep-submit">Update Password</button>
            </form>
        </div>
    </div>
</div>

<script>
function openEditProfile(tab) {
    document.getElementById('editProfileModal').classList.add('show');
    switchEpTab(tab || 'profile');
}
function closeEditProfile() {
    document.getElementById('editProfileModal').classList.remove('show');
}
function switchEpTab(tab) {
    const isProfile = tab === 'profile';
    document.getElementById('epTabProfile').classList.toggle('active', isProfile);
    document.getElementById('epTabPassword').classList.toggle('active', !isProfile);
    document.getElementById('epPanelProfile').classList.toggle('active', isProfile);
    document.getElementById('epPanelPassword').classList.toggle('active', !isProfile);
}
// Close on backdrop click (but not when clicking inside the modal box itself)
document.getElementById('editProfileModal').addEventListener('click', function(e) {
    if (e.target === this) closeEditProfile();
});
<?php if ($openModalTab): ?>
// A profile/password form was just submitted — reopen the modal on the right tab
// so the success/error message above is actually visible instead of getting lost.
window.addEventListener('DOMContentLoaded', function() {
    openEditProfile('<?= $openModalTab ?>');
});
<?php endif; ?>
</script>

<?php include 'includes/footer.php'; ?>
</body>
</html>
