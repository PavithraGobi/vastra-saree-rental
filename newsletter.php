<?php
// Start session if not already started
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once __DIR__ . '/config/db.php';
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/csrf.php';
require_once __DIR__ . '/includes/validation.php';

$message = '';
$message_type = '';
$email = '';

// Handle subscription
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    csrfVerify();
    
    $action = $_POST['action'];
    $email = trim($_POST['email'] ?? '');
    
    if (empty($email)) {
        $message = 'Please enter your email address.';
        $message_type = 'error';
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $message = 'Please enter a valid email address.';
        $message_type = 'error';
    } else {
        if ($action === 'subscribe') {
            // Check if already subscribed
            $check = $pdo->prepare("SELECT id, status FROM newsletter_subscribers WHERE email = ?");
            $check->execute([$email]);
            $existing = $check->fetch();
            
            if ($existing) {
                if ($existing['status'] === 'active') {
                    // Already subscribed - redirect to collections with message
                    $_SESSION['subscription_message'] = '✨ You\'re already part of the inner circle! Welcome back.';
                    $_SESSION['subscription_type'] = 'info';
                    header('Location: ' . url('collections.php'));
                    exit;
                } else {
                    // Reactivate
                    $stmt = $pdo->prepare("
                        UPDATE newsletter_subscribers 
                        SET status = 'active', subscribed_at = NOW()
                        WHERE id = ?
                    ");
                    $stmt->execute([$existing['id']]);
                    
                    // Set session message and redirect to collections
                    $_SESSION['subscription_message'] = '🎉 Welcome back! Your subscription has been reactivated.';
                    $_SESSION['subscription_type'] = 'success';
                    header('Location: ' . url('collections.php'));
                    exit;
                }
            } else {
                // Insert new subscriber
                $stmt = $pdo->prepare("
                    INSERT INTO newsletter_subscribers (email, subscribed_at, status) 
                    VALUES (?, NOW(), 'active')
                ");
                $stmt->execute([$email]);
                
                // Set session message and redirect to collections
                $_SESSION['subscription_message'] = '🎉 Thank you for subscribing! Welcome to the inner circle.';
                $_SESSION['subscription_type'] = 'success';
                header('Location: ' . url('collections.php'));
                exit;
            }
        } elseif ($action === 'unsubscribe') {
            $stmt = $pdo->prepare("
                UPDATE newsletter_subscribers 
                SET status = 'unsubscribed'
                WHERE email = ? AND status = 'active'
            ");
            $stmt->execute([$email]);
            
            if ($stmt->rowCount() > 0) {
                $message = 'You have been unsubscribed successfully. We\'ll miss you!';
                $message_type = 'info';
                $email = '';
            } else {
                $message = 'This email is not currently subscribed.';
                $message_type = 'error';
            }
        }
    }
}

// Handle unsubscribe via GET (from email links)
if (isset($_GET['unsubscribe']) && isset($_GET['email'])) {
    $email = trim($_GET['email']);
    if (filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $stmt = $pdo->prepare("
            UPDATE newsletter_subscribers 
            SET status = 'unsubscribed'
            WHERE email = ? AND status = 'active'
        ");
        $stmt->execute([$email]);
        
        if ($stmt->rowCount() > 0) {
            $message = 'You have been unsubscribed successfully.';
            $message_type = 'info';
        } else {
            $message = 'You are already unsubscribed or not in our list.';
            $message_type = 'error';
        }
    }
}

// Get subscriber count for display
$stmt = $pdo->query("SELECT COUNT(*) FROM newsletter_subscribers WHERE status = 'active'");
$subscriber_count = $stmt->fetchColumn();

// Check for session message (after redirect from subscription)
if (isset($_SESSION['subscription_message'])) {
    $message = $_SESSION['subscription_message'];
    $message_type = $_SESSION['subscription_type'] ?? 'success';
    unset($_SESSION['subscription_message']);
    unset($_SESSION['subscription_type']);
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>The Edit — VASTRA™</title>
    <link rel="icon" type="image/svg+xml" href="<?= asset("favicon.svg") ?>">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Playfair+Display:ital,wght@0,400;0,500;0,600;0,700;0,800;1,400;1,500;1,600;1,700&family=DM+Sans:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="<?= url("css/style.css") ?>">
    <style>
        /* ============================================================
           NEWSLETTER - PUBLIC PREMIUM SIGNUP
           ============================================================ */
        
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }
        
        body {
            background: #F8F5F0;
            font-family: 'DM Sans', sans-serif;
            color: #2C1215;
        }
        
        /* ─── BANNER ─── */
        .banner {
            background: linear-gradient(135deg, #1A0A0C 0%, #2C1215 50%, #3D1A1F 100%);
            padding: 64px 5% 56px;
            text-align: center;
            position: relative;
            overflow: hidden;
        }
        
        .banner::before {
            content: '✦';
            position: absolute;
            top: -30px;
            right: 10%;
            font-size: 160px;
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
        
        .banner .badge {
            display: inline-block;
            padding: 4px 18px;
            border: 1px solid rgba(201, 168, 76, 0.15);
            border-radius: 30px;
            font-size: 0.6rem;
            color: rgba(201, 168, 76, 0.5);
            letter-spacing: 2px;
            text-transform: uppercase;
            margin-bottom: 12px;
            background: rgba(201, 168, 76, 0.04);
        }
        
        .banner h1 {
            font-family: 'Playfair Display', serif;
            font-size: 3rem;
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
            font-size: 1rem;
            font-weight: 300;
            margin-top: 6px;
            letter-spacing: 0.5px;
            max-width: 500px;
            margin-left: auto;
            margin-right: auto;
            position: relative;
        }
        
        .banner .subscriber-count {
            display: inline-block;
            margin-top: 14px;
            padding: 6px 20px;
            border: 1px solid rgba(201, 168, 76, 0.15);
            border-radius: 30px;
            font-size: 0.7rem;
            color: rgba(201, 168, 76, 0.5);
            letter-spacing: 1px;
            background: rgba(201, 168, 76, 0.04);
            position: relative;
        }
        
        /* ─── MAIN CONTENT ─── */
        .main {
            max-width: 900px;
            margin: 0 auto;
            padding: 48px 5% 60px;
        }
        
        /* ─── INTRO ─── */
        .intro {
            text-align: center;
            max-width: 560px;
            margin: 0 auto 36px;
        }
        
        .intro h2 {
            font-family: 'Playfair Display', serif;
            font-size: 1.8rem;
            font-weight: 600;
            color: #2C1215;
        }
        
        .intro h2 span {
            color: #C9A84C;
        }
        
        .intro p {
            color: #8A7A6A;
            font-size: 0.95rem;
            font-weight: 300;
            line-height: 1.7;
            margin-top: 4px;
        }
        
        /* ─── PERKS ─── */
        .perks {
            display: grid;
            grid-template-columns: repeat(4, 1fr);
            gap: 16px;
            margin-bottom: 40px;
        }
        
        .perk {
            background: #FFFFFF;
            border-radius: 14px;
            padding: 22px 16px;
            text-align: center;
            border: 1px solid rgba(201, 168, 76, 0.06);
            transition: all 0.3s ease;
            box-shadow: 0 2px 12px rgba(0,0,0,0.02);
        }
        
        .perk:hover {
            border-color: rgba(201, 168, 76, 0.15);
            transform: translateY(-3px);
            box-shadow: 0 8px 28px rgba(0,0,0,0.04);
        }
        
        .perk .icon {
            font-size: 2rem;
            display: block;
            margin-bottom: 6px;
        }
        
        .perk .label {
            font-size: 0.75rem;
            font-weight: 600;
            color: #2C1215;
            letter-spacing: 0.3px;
        }
        
        .perk .desc {
            font-size: 0.65rem;
            color: #8A7A6A;
            font-weight: 300;
            margin-top: 2px;
        }
        
        /* ─── FORM CARD ─── */
        .form-card {
            background: #FFFFFF;
            border-radius: 20px;
            border: 1px solid rgba(201, 168, 76, 0.06);
            padding: 44px 48px 48px;
            box-shadow: 0 4px 24px rgba(0,0,0,0.03);
            max-width: 640px;
            margin: 0 auto;
        }
        
        .form-card .tag {
            display: inline-block;
            font-size: 0.6rem;
            font-weight: 600;
            letter-spacing: 1.5px;
            text-transform: uppercase;
            color: #C9A84C;
            background: rgba(201, 168, 76, 0.08);
            padding: 3px 14px;
            border-radius: 20px;
            margin-bottom: 12px;
        }
        
        .form-card h3 {
            font-family: 'Playfair Display', serif;
            font-size: 1.5rem;
            font-weight: 600;
            color: #2C1215;
            margin-bottom: 4px;
        }
        
        .form-card h3 em {
            color: #C9A84C;
            font-style: italic;
        }
        
        .form-card .sub {
            color: #8A7A6A;
            font-size: 0.85rem;
            font-weight: 300;
            margin-bottom: 20px;
            line-height: 1.6;
        }
        
        /* ─── ALERT MESSAGES ─── */
        .alert {
            padding: 14px 20px;
            border-radius: 12px;
            margin-bottom: 20px;
            font-size: 0.85rem;
            display: flex;
            align-items: center;
            gap: 12px;
            font-weight: 400;
            line-height: 1.5;
            animation: alertSlideIn 0.4s ease forwards;
        }
        
        @keyframes alertSlideIn {
            from {
                opacity: 0;
                transform: translateY(-8px);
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
            font-size: 1.3rem;
        }
        
        .alert-error {
            background: #FDF0F0;
            border: 1px solid rgba(107, 31, 42, 0.15);
            color: #6B1F2A;
        }
        
        .alert-error .icon {
            color: #6B1F2A;
            font-size: 1.3rem;
        }
        
        .alert-info {
            background: #F5F0E8;
            border: 1px solid rgba(201, 168, 76, 0.15);
            color: #8A7A6A;
        }
        
        .alert-info .icon {
            color: #C9A84C;
            font-size: 1.3rem;
        }
        
        /* ─── FORM ─── */
        .form-group {
            display: flex;
            gap: 10px;
            flex-wrap: wrap;
        }
        
        .form-group input {
            flex: 1;
            min-width: 200px;
            padding: 14px 20px;
            border: 1px solid #E8E0D8;
            border-radius: 10px;
            font-size: 0.85rem;
            font-family: 'DM Sans', sans-serif;
            transition: all 0.25s ease;
            background: #FAF8F5;
            color: #2C1215;
        }
        
        .form-group input:focus {
            outline: none;
            border-color: #C9A84C;
            background: #FFFFFF;
            box-shadow: 0 0 0 3px rgba(201,168,76,0.08);
        }
        
        .form-group input::placeholder {
            color: #C2B6A8;
            font-weight: 300;
        }
        
        .btn-subscribe {
            padding: 14px 36px;
            background: #2C1215;
            color: #C9A84C;
            border: none;
            border-radius: 10px;
            font-size: 0.8rem;
            font-weight: 600;
            letter-spacing: 0.8px;
            font-family: 'DM Sans', sans-serif;
            cursor: pointer;
            transition: all 0.3s ease;
            white-space: nowrap;
        }
        
        .btn-subscribe:hover {
            background: #1A0A0C;
            transform: translateY(-2px);
            box-shadow: 0 4px 16px rgba(44,18,21,0.12);
        }
        
        .btn-subscribe:active {
            transform: translateY(0);
        }
        
        /* ─── FORM FOOTER ─── */
        .form-foot {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-top: 16px;
            flex-wrap: wrap;
            gap: 10px;
        }
        
        .form-foot .note {
            font-size: 0.7rem;
            color: #C2B6A8;
            display: flex;
            align-items: center;
            gap: 4px;
        }
        
        .btn-unsubscribe {
            padding: 8px 18px;
            background: transparent;
            color: #C2B6A8;
            border: 1px solid #E8E0D8;
            border-radius: 8px;
            font-size: 0.65rem;
            font-weight: 500;
            font-family: 'DM Sans', sans-serif;
            cursor: pointer;
            transition: all 0.25s ease;
        }
        
        .btn-unsubscribe:hover {
            border-color: #6B1F2A;
            color: #6B1F2A;
            background: rgba(107,31,42,0.04);
        }
        
        /* ─── TRUST ─── */
        .trust {
            display: flex;
            justify-content: center;
            gap: 24px;
            margin-top: 24px;
            flex-wrap: wrap;
        }
        
        .trust-item {
            display: flex;
            align-items: center;
            gap: 6px;
            font-size: 0.68rem;
            color: #8A7A6A;
        }
        
        .trust-item .icon {
            font-size: 0.9rem;
        }
        
        /* ─── RESPONSIVE ─── */
        @media (max-width: 768px) {
            .banner {
                padding: 40px 4% 32px;
            }
            
            .banner h1 {
                font-size: 2rem;
            }
            
            .banner p {
                font-size: 0.82rem;
            }
            
            .banner::before {
                font-size: 80px;
                top: -10px;
            }
            
            .main {
                padding: 32px 4% 40px;
            }
            
            .intro h2 {
                font-size: 1.4rem;
            }
            
            .intro p {
                font-size: 0.85rem;
            }
            
            .perks {
                grid-template-columns: 1fr 1fr;
                gap: 12px;
            }
            
            .perk {
                padding: 16px 14px;
            }
            
            .perk .icon {
                font-size: 1.6rem;
            }
            
            .form-card {
                padding: 28px 24px 32px;
            }
            
            .form-card h3 {
                font-size: 1.2rem;
            }
            
            .form-group {
                flex-direction: column;
            }
            
            .form-group input {
                min-width: 100%;
                padding: 12px 16px;
            }
            
            .btn-subscribe {
                width: 100%;
                justify-content: center;
                padding: 12px;
            }
            
            .form-foot {
                flex-direction: column;
                align-items: stretch;
            }
            
            .trust {
                gap: 16px;
            }
        }
        
        @media (max-width: 480px) {
            .banner {
                padding: 28px 4% 24px;
            }
            
            .banner h1 {
                font-size: 1.5rem;
            }
            
            .banner .badge {
                font-size: 0.5rem;
                padding: 3px 12px;
            }
            
            .banner .subscriber-count {
                font-size: 0.6rem;
                padding: 4px 14px;
            }
            
            .main {
                padding: 24px 4% 32px;
            }
            
            .intro h2 {
                font-size: 1.2rem;
            }
            
            .intro p {
                font-size: 0.78rem;
            }
            
            .perks {
                grid-template-columns: 1fr 1fr;
                gap: 8px;
            }
            
            .perk {
                padding: 12px 10px;
                border-radius: 10px;
            }
            
            .perk .icon {
                font-size: 1.3rem;
                margin-bottom: 2px;
            }
            
            .perk .label {
                font-size: 0.65rem;
            }
            
            .perk .desc {
                font-size: 0.55rem;
            }
            
            .form-card {
                padding: 20px 16px 24px;
                border-radius: 16px;
            }
            
            .form-card h3 {
                font-size: 1rem;
            }
            
            .form-card .sub {
                font-size: 0.75rem;
            }
            
            .form-group input {
                padding: 10px 14px;
                font-size: 0.78rem;
                border-radius: 8px;
            }
            
            .btn-subscribe {
                font-size: 0.72rem;
                padding: 10px;
                border-radius: 8px;
            }
            
            .form-foot .note {
                font-size: 0.6rem;
            }
            
            .btn-unsubscribe {
                font-size: 0.58rem;
                padding: 6px 14px;
            }
            
            .alert {
                font-size: 0.72rem;
                padding: 10px 14px;
                border-radius: 8px;
            }
            
            .trust-item {
                font-size: 0.6rem;
            }
        }
    </style>
</head>
<body>

<?php include __DIR__ . '/includes/navbar.php'; ?>

<!-- ─── BANNER ─── -->
<div class="banner">
    <span class="badge">✦ Exclusive Access</span>
    <h1>The <em>Edit</em></h1>
    <p>Join the inner circle. Be the first to know.</p>
    <span class="subscriber-count"><?= number_format($subscriber_count) ?>+ style insiders</span>
</div>

<!-- ─── MAIN ─── -->
<div class="main">

    <!-- Intro -->
    <div class="intro">
        <h2>Become a <span>VASTRA</span> Insider</h2>
        <p>
            Receive weekly edits, early access to new collections, 
            and member-only offers — curated for the modern woman.
        </p>
    </div>

    <!-- Perks -->
    <div class="perks">
        <div class="perk">
            <span class="icon">🥻</span>
            <div class="label">First Look</div>
            <div class="desc">New arrivals before anyone else</div>
        </div>
        <div class="perk">
            <span class="icon">✨</span>
            <div class="label">10% Off</div>
            <div class="desc">On your first rental</div>
        </div>
        <div class="perk">
            <span class="icon">💡</span>
            <div class="label">Style Stories</div>
            <div class="desc">Curated looks &amp; inspiration</div>
        </div>
        <div class="perk">
            <span class="icon">🎁</span>
            <div class="label">Exclusive Offers</div>
            <div class="desc">Member-only drops &amp; sales</div>
        </div>
    </div>

    <!-- Form -->
    <div class="form-card">
        <span class="tag">✦ Subscribe</span>
        <h3>Join the <em>Inner Circle</em></h3>
        <p class="sub">
            Get early access to new arrivals, styling inspiration, 
            and exclusive member offers.
        </p>

        <?php if ($message): ?>
            <div class="alert alert-<?= $message_type ?>">
                <span class="icon">
                    <?php if ($message_type === 'success'): ?>
                        ✓
                    <?php elseif ($message_type === 'error'): ?>
                        ✕
                    <?php else: ?>
                        ℹ
                    <?php endif; ?>
                </span>
                <?= htmlspecialchars($message) ?>
            </div>
        <?php endif; ?>

        <form method="POST" id="newsletterForm">
            <?php csrfField(); ?>
            <input type="hidden" name="action" value="subscribe">
            <div class="form-group">
                <input type="email" name="email" id="emailInput" placeholder="Enter your email" required value="<?= htmlspecialchars($email) ?>">
                <button type="submit" class="btn-subscribe" id="subscribeBtn">Subscribe →</button>
            </div>
            <div class="form-foot">
                <span class="note">🔒 No spam. Unsubscribe anytime.</span>
                <button type="button" class="btn-unsubscribe" onclick="handleUnsubscribe()">Unsubscribe</button>
            </div>
        </form>

        <!-- Trust -->
        <div class="trust">
            <span class="trust-item"><span class="icon">✓</span> Weekly curated picks</span>
            <span class="trust-item"><span class="icon">✓</span> Member-only discounts</span>
            <span class="trust-item"><span class="icon">✓</span> Easy unsubscribe</span>
        </div>
    </div>

</div>

<?php include __DIR__ . '/includes/footer.php'; ?>

<!-- ─── TOAST ─── -->
<div id="toast"></div>

<script>
const SITE_URL = '<?= SITE_URL ?>';

function handleUnsubscribe() {
    const form = document.getElementById('newsletterForm');
    const input = document.getElementById('emailInput');
    
    if (!input.value) {
        showToast('Please enter your email address to unsubscribe.', 'error');
        return;
    }
    
    if (confirm('Are you sure you want to unsubscribe from the VASTRA newsletter?')) {
        const actionInput = form.querySelector('input[name="action"]');
        actionInput.value = 'unsubscribe';
        form.submit();
    }
}

function showToast(message, type = 'info') {
    const toast = document.getElementById('toast');
    if (!toast) return;
    
    toast.textContent = message;
    toast.className = type;
    toast.style.display = 'block';
    
    clearTimeout(toast._timeout);
    toast._timeout = setTimeout(() => {
        toast.style.display = 'none';
    }, 3500);
}
</script>

</body>
</html>