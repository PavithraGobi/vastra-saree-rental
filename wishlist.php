<?php
require_once 'config/db.php';
require_once 'includes/auth.php';
requireLogin();

// Get wishlist items
$stmt = $pdo->prepare("
    SELECT w.*, s.name, s.image, s.price_per_day, s.deposit_amount,
           s.occasion, s.fabric, s.badge, s.available
    FROM wishlist w
    JOIN sarees s ON w.saree_id = s.id
    WHERE w.user_id = ?
    ORDER BY w.id DESC
");
$stmt->execute([$_SESSION['user_id']]);
$wishlist = $stmt->fetchAll();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>My Wishlist — VASTRA™</title>
    <link rel="icon" type="image/svg+xml" href="<?= asset("favicon.svg") ?>">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Playfair+Display:ital,wght@0,400;0,500;0,600;0,700;0,800;1,400;1,500;1,600;1,700&family=DM+Sans:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="<?= url("css/style.css") ?>">
    <style>
        /* ============================================================
           WISHLIST PAGE - PREMIUM LUXURY STYLING
           ============================================================ */
        
        /* ── PAGE BANNER ── */
        .wishlist-banner {
            background: linear-gradient(135deg, #1A0A0C 0%, #2C1215 50%, #3D1A1F 100%);
            padding: 56px 5% 48px;
            text-align: center;
            position: relative;
            overflow: hidden;
        }
        
        .wishlist-banner::before {
            content: '✦';
            position: absolute;
            top: -20px;
            right: 10%;
            font-size: 120px;
            color: rgba(201, 168, 76, 0.04);
            font-family: 'Playfair Display', serif;
        }
        
        .wishlist-banner h1 {
            font-family: 'Playfair Display', serif;
            font-size: 2.8rem;
            font-weight: 600;
            color: #FFFFFF;
            margin-bottom: 6px;
            letter-spacing: 2px;
            position: relative;
        }
        
        .wishlist-banner p {
            color: rgba(255, 255, 255, 0.4);
            font-size: 0.95rem;
            font-weight: 300;
            letter-spacing: 1px;
            position: relative;
        }
        
        .wishlist-banner .wishlist-count {
            display: inline-block;
            margin-top: 12px;
            padding: 4px 16px;
            border: 1px solid rgba(201, 168, 76, 0.2);
            border-radius: 20px;
            font-size: 0.7rem;
            color: rgba(201, 168, 76, 0.6);
            letter-spacing: 1.5px;
            text-transform: uppercase;
            position: relative;
        }
        
        /* ── MAIN CONTAINER ── */
        .wishlist-wrap {
            max-width: 1200px;
            margin: 0 auto;
            padding: 48px 5% 60px;
            min-height: 60vh;
        }
        
        /* ── WISHLIST HEADER ── */
        .wishlist-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 32px;
            flex-wrap: wrap;
            gap: 16px;
        }
        
        .wishlist-header-left {
            display: flex;
            align-items: center;
            gap: 12px;
        }
        
        .wishlist-header-left .heart-icon {
            font-size: 1.4rem;
            color: #C9A84C;
            opacity: 0.6;
        }
        
        .wishlist-header-left h2 {
            font-family: 'Playfair Display', serif;
            font-size: 1.4rem;
            font-weight: 600;
            color: #2C1215;
            margin: 0;
        }
        
        .wishlist-header-left span {
            color: #8A7A6A;
            font-size: 0.85rem;
            font-weight: 300;
        }
        
        .wishlist-actions {
            display: flex;
            gap: 12px;
        }
        
        .btn-share {
            display: inline-flex;
            align-items: center;
            gap: 6px;
            padding: 8px 18px;
            border: 1px solid #E8E0D8;
            border-radius: 8px;
            background: transparent;
            color: #8A7A6A;
            font-size: 0.75rem;
            font-weight: 500;
            cursor: pointer;
            transition: all 0.3s ease;
            font-family: 'DM Sans', sans-serif;
            text-decoration: none;
        }
        
        .btn-share:hover {
            border-color: #C9A84C;
            color: #2C1215;
            background: rgba(201, 168, 76, 0.04);
        }
        
        .btn-share svg {
            width: 14px;
            height: 14px;
        }
        
        /* ── WISHLIST GRID ── */
        .wishlist-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(min(280px, 100%), 1fr));
            gap: 28px;
        }
        
        /* ── WISHLIST CARD ── */
        .wish-card {
            background: #FFFFFF;
            border-radius: 16px;
            overflow: hidden;
            border: 1px solid rgba(201, 168, 76, 0.08);
            transition: all 0.4s ease;
            position: relative;
            box-shadow: 0 2px 12px rgba(44, 18, 21, 0.04);
        }
        
        .wish-card:hover {
            transform: translateY(-6px);
            border-color: #C9A84C;
            box-shadow: 0 12px 40px rgba(44, 18, 21, 0.08);
        }
        
        /* ── CARD IMAGE ── */
        .wish-img {
            height: 300px;
            overflow: hidden;
            position: relative;
            background: #F5F0E8;
        }
        
        .wish-img img {
            width: 100%;
            height: 100%;
            object-fit: cover;
            transition: transform 0.6s ease;
        }
        
        .wish-card:hover .wish-img img {
            transform: scale(1.03);
        }
        
        /* ── BADGE ── */
        .wish-badge {
            position: absolute;
            top: 14px;
            left: 14px;
            padding: 4px 12px;
            border-radius: 20px;
            font-size: 0.6rem;
            font-weight: 600;
            letter-spacing: 1px;
            text-transform: uppercase;
            background: #C9A84C;
            color: #1A0A0C;
        }
        
        .wish-badge.sold-out {
            background: #6B1F2A;
            color: #FFFFFF;
        }
        
        .wish-badge.new {
            background: #2C1215;
            color: #C9A84C;
        }
        
        /* ── REMOVE BUTTON ── */
        .wish-remove {
            position: absolute;
            top: 14px;
            right: 14px;
            width: 34px;
            height: 34px;
            border-radius: 50%;
            background: rgba(255, 255, 255, 0.92);
            border: 1px solid rgba(0, 0, 0, 0.04);
            cursor: pointer;
            font-size: 0;
            display: flex;
            align-items: center;
            justify-content: center;
            transition: all 0.3s ease;
            backdrop-filter: blur(4px);
            color: #8A7A6A;
        }
        
        .wish-remove:hover {
            background: #6B1F2A;
            color: #FFFFFF;
            transform: scale(1.05);
        }
        
        .wish-remove svg {
            width: 16px;
            height: 16px;
            transition: transform 0.3s ease;
        }
        
        .wish-remove:hover svg {
            transform: rotate(90deg);
        }
        
        /* ── UNAVAILABLE OVERLAY ── */
        .unavailable-overlay {
            position: absolute;
            inset: 0;
            background: rgba(0, 0, 0, 0.5);
            display: flex;
            align-items: center;
            justify-content: center;
            backdrop-filter: blur(2px);
        }
        
        .unavailable-overlay span {
            padding: 6px 20px;
            background: rgba(255, 255, 255, 0.9);
            border-radius: 20px;
            font-size: 0.7rem;
            font-weight: 600;
            letter-spacing: 1.5px;
            text-transform: uppercase;
            color: #6B1F2A;
        }
        
        /* ── CARD BODY ── */
        .wish-body {
            padding: 18px 20px 20px;
        }
        
        .wish-name {
            font-family: 'Playfair Display', serif;
            font-size: 1rem;
            font-weight: 600;
            color: #2C1215;
            margin-bottom: 4px;
            line-height: 1.3;
        }
        
        .wish-sub {
            font-size: 0.7rem;
            color: #8A7A6A;
            letter-spacing: 0.5px;
            margin-bottom: 8px;
            font-weight: 400;
        }
        
        .wish-meta {
            display: flex;
            align-items: center;
            gap: 12px;
            margin-bottom: 12px;
            flex-wrap: wrap;
        }
        
        .wish-meta span {
            font-size: 0.65rem;
            color: #8A7A6A;
            background: #F5F0E8;
            padding: 2px 10px;
            border-radius: 12px;
            letter-spacing: 0.3px;
        }
        
        .wish-price {
            display: flex;
            align-items: baseline;
            gap: 6px;
            margin-bottom: 14px;
        }
        
        .wish-price .amount {
            font-size: 1.15rem;
            font-weight: 700;
            color: #2C1215;
        }
        
        .wish-price .period {
            font-size: 0.7rem;
            font-weight: 400;
            color: #8A7A6A;
        }
        
        .wish-price .deposit {
            font-size: 0.65rem;
            color: #8A7A6A;
            font-weight: 300;
        }
        
        .wish-price .deposit strong {
            color: #2C1215;
            font-weight: 500;
        }
        
        /* ── CARD BUTTONS ── */
        .wish-btns {
            display: flex;
            gap: 10px;
        }
        
        .btn-wish-outline {
            flex: 1;
            text-align: center;
            padding: 9px 12px;
            border: 1px solid #E8E0D8;
            border-radius: 8px;
            font-size: 0.7rem;
            font-weight: 500;
            text-decoration: none;
            color: #8A7A6A;
            background: transparent;
            transition: all 0.3s ease;
            font-family: 'DM Sans', sans-serif;
            cursor: pointer;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 4px;
        }
        
        .btn-wish-outline:hover {
            border-color: #C9A84C;
            color: #2C1215;
            background: rgba(201, 168, 76, 0.04);
        }
        
        .btn-wish-primary {
            flex: 1.5;
            text-align: center;
            padding: 9px 12px;
            background: #2C1215;
            border: 1px solid #2C1215;
            border-radius: 8px;
            font-size: 0.7rem;
            font-weight: 600;
            text-decoration: none;
            color: #C9A84C;
            transition: all 0.3s ease;
            font-family: 'DM Sans', sans-serif;
            cursor: pointer;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 4px;
        }
        
        .btn-wish-primary:hover {
            background: #1A0A0C;
            transform: translateY(-2px);
            box-shadow: 0 4px 16px rgba(44, 18, 21, 0.15);
        }
        
        .btn-wish-primary.disabled {
            opacity: 0.4;
            cursor: not-allowed;
            transform: none !important;
            box-shadow: none !important;
        }
        
        /* ── EMPTY STATE ── */
        .empty-state {
            text-align: center;
            padding: 80px 20px;
            background: #FFFFFF;
            border-radius: 20px;
            border: 1px solid rgba(201, 168, 76, 0.08);
        }
        
        .empty-state .empty-icon {
            font-size: 4rem;
            margin-bottom: 16px;
            display: block;
            opacity: 0.5;
        }
        
        .empty-state h3 {
            font-family: 'Playfair Display', serif;
            font-size: 1.4rem;
            font-weight: 600;
            color: #2C1215;
            margin-bottom: 6px;
        }
        
        .empty-state p {
            color: #8A7A6A;
            font-size: 0.9rem;
            max-width: 380px;
            margin: 0 auto 20px;
            font-weight: 300;
        }
        
        .btn-empty-cta {
            display: inline-block;
            padding: 12px 36px;
            background: #2C1215;
            color: #C9A84C;
            border: none;
            border-radius: 8px;
            font-size: 0.8rem;
            font-weight: 600;
            text-decoration: none;
            transition: all 0.3s ease;
            font-family: 'DM Sans', sans-serif;
            letter-spacing: 1px;
        }
        
        .btn-empty-cta:hover {
            background: #1A0A0C;
            transform: translateY(-2px);
            box-shadow: 0 4px 20px rgba(44, 18, 21, 0.15);
        }
        
        /* ── TOAST ── */
        #toast {
            position: fixed;
            bottom: 24px;
            right: 24px;
            padding: 14px 24px;
            border-radius: 8px;
            background: #2C1215;
            color: #C9A84C;
            font-weight: 500;
            box-shadow: 0 8px 24px rgba(44, 18, 21, 0.15);
            z-index: 9999;
            display: none;
            animation: toastSlideUp 0.3s ease forwards;
            font-family: 'DM Sans', sans-serif;
            font-size: 0.85rem;
        }
        
        #toast.error {
            background: #6B1F2A;
            color: #FFFFFF;
        }
        
        #toast.success {
            background: #2C1215;
            color: #C9A84C;
        }
        
        @keyframes toastSlideUp {
            from {
                opacity: 0;
                transform: translateY(16px);
            }
            to {
                opacity: 1;
                transform: translateY(0);
            }
        }
        
        /* ── RESPONSIVE ── */
        @media (max-width: 992px) {
            .wishlist-grid {
                grid-template-columns: repeat(auto-fill, minmax(min(240px, 100%), 1fr));
                gap: 24px;
            }
        }
        
        @media (max-width: 768px) {
            .wishlist-banner {
                padding: 40px 5% 32px;
            }
            
            .wishlist-banner h1 {
                font-size: 2rem;
            }
            
            .wishlist-banner::before {
                font-size: 80px;
                top: -10px;
            }
            
            .wishlist-wrap {
                padding: 32px 4% 40px;
            }
            
            .wishlist-header {
                flex-direction: column;
                align-items: flex-start;
                gap: 12px;
            }
            
            .wishlist-actions {
                width: 100%;
            }
            
            .btn-share {
                flex: 1;
                justify-content: center;
            }
            
            .wishlist-grid {
                grid-template-columns: 1fr;
                gap: 20px;
            }
            
            .wish-img {
                height: 220px;
            }
            
            .wish-body {
                padding: 14px 16px 16px;
            }
            
            .wish-name {
                font-size: 0.9rem;
            }
            
            .wish-btns {
                flex-direction: column;
            }
            
            .btn-wish-outline,
            .btn-wish-primary {
                flex: 1;
            }
            
            .empty-state {
                padding: 40px 16px;
            }
        }
        
        @media (max-width: 480px) {
            .wishlist-banner h1 {
                font-size: 1.6rem;
            }
            
            .wishlist-banner p {
                font-size: 0.8rem;
            }
            
            .wishlist-grid {
                grid-template-columns: 1fr 1fr;
                gap: 14px;
            }
            
            .wish-img {
                height: 180px;
            }
            
            .wish-body {
                padding: 12px 12px 14px;
            }
            
            .wish-name {
                font-size: 0.8rem;
            }
            
            .wish-sub {
                font-size: 0.6rem;
            }
            
            .wish-price .amount {
                font-size: 0.95rem;
            }
            
            .wish-remove {
                width: 28px;
                height: 28px;
                top: 8px;
                right: 8px;
            }
            
            .wish-remove svg {
                width: 14px;
                height: 14px;
            }
            
            .wish-badge {
                font-size: 0.5rem;
                padding: 2px 8px;
                top: 8px;
                left: 8px;
            }
            
            .btn-wish-outline,
            .btn-wish-primary {
                font-size: 0.6rem;
                padding: 7px 10px;
            }
            
            .wishlist-header-left h2 {
                font-size: 1.1rem;
            }
            
            .empty-state .empty-icon {
                font-size: 3rem;
            }
            
            .empty-state h3 {
                font-size: 1.1rem;
            }
        }
    </style>
</head>
<body>

<?php include 'includes/navbar.php'; ?>

<!-- ─── BANNER ─── -->
<div class="wishlist-banner">
    <h1>My Wishlist</h1>
    <p>Sarees you love — saved for later</p>
    <?php if (!empty($wishlist)): ?>
        <span class="wishlist-count"><?= count($wishlist) ?> items saved</span>
    <?php endif; ?>
</div>

<!-- ─── MAIN CONTENT ─── -->
<div class="wishlist-wrap">

    <?php if (empty($wishlist)): ?>
        
        <!-- ─── EMPTY STATE ─── -->
        <div class="empty-state">
            <span class="empty-icon">♡</span>
            <h3>Your wishlist is empty</h3>
            <p>Save sarees you love so you can find them easily when you're ready to rent.</p>
            <a href="<?= url("browse.php") ?>" class="btn-empty-cta">Discover Sarees →</a>
        </div>
        
    <?php else: ?>
        
        <!-- ─── HEADER WITH ACTIONS ─── -->
        <div class="wishlist-header">
            <div class="wishlist-header-left">
                <span class="heart-icon">♡</span>
                <h2>Saved Items</h2>
                <span>(<?= count($wishlist) ?>)</span>
            </div>
            <div class="wishlist-actions">
                <button class="btn-share" onclick="shareWishlist()">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                        <circle cx="18" cy="5" r="3"/>
                        <circle cx="6" cy="12" r="3"/>
                        <circle cx="18" cy="19" r="3"/>
                        <line x1="8.59" y1="13.51" x2="15.42" y2="17.49"/>
                        <line x1="15.41" y1="6.51" x2="8.59" y2="10.49"/>
                    </svg>
                    Share
                </button>
                <a href="<?= url("browse.php") ?>" class="btn-share">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                        <path d="M19 12H5M12 19l-7-7 7-7"/>
                    </svg>
                    Continue Shopping
                </a>
            </div>
        </div>
        
        <!-- ─── WISHLIST GRID ─── -->
        <div class="wishlist-grid">
            <?php foreach ($wishlist as $item):
                $img = $item['image'];
                $src = str_starts_with($img, 'http') ? $img : url('uploads/sarees/') . $img;
                $isAvailable = (bool)$item['available'];
            ?>
                <div class="wish-card" id="wish-<?= $item['saree_id'] ?>">
                    
                    <!-- Image -->
                    <div class="wish-img">
                        <img src="<?= htmlspecialchars($src, ENT_QUOTES, 'UTF-8') ?>"
                             alt="<?= htmlspecialchars($item['name'], ENT_QUOTES, 'UTF-8') ?>"
                             loading="lazy"
                             onerror="this.onerror=null;this.src='https://images.unsplash.com/photo-1610030469983-98e550d6193c?w=400'">
                        
                        <!-- Badge -->
                        <?php if ($item['badge']): ?>
                            <span class="wish-badge <?= strtolower($item['badge']) === 'sold out' ? 'sold-out' : 'new' ?>">
                                <?= htmlspecialchars($item['badge']) ?>
                            </span>
                        <?php endif; ?>
                        
                        <!-- Unavailable Overlay -->
                        <?php if (!$isAvailable): ?>
                            <div class="unavailable-overlay">
                                <span>Currently Unavailable</span>
                            </div>
                        <?php endif; ?>
                        
                        <!-- Remove Button -->
                        <button type="button" class="wish-remove" onclick="removeWishlist(<?= $item['saree_id'] ?>)" title="Remove from wishlist">
                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                <line x1="18" y1="6" x2="6" y2="18"/>
                                <line x1="6" y1="6" x2="18" y2="18"/>
                            </svg>
                        </button>
                    </div>
                    
                    <!-- Body -->
                    <div class="wish-body">
                        <div class="wish-name"><?= htmlspecialchars($item['name']) ?></div>
                        <div class="wish-sub">
                            <?= htmlspecialchars($item['occasion'] ?? 'Classic') ?>
                            <?php if ($item['fabric']): ?>
                                • <?= htmlspecialchars($item['fabric']) ?>
                            <?php endif; ?>
                        </div>
                        
                        <div class="wish-meta">
                            <?php if ($item['occasion']): ?>
                                <span><?= htmlspecialchars($item['occasion']) ?></span>
                            <?php endif; ?>
                            <?php if ($item['fabric']): ?>
                                <span><?= htmlspecialchars($item['fabric']) ?></span>
                            <?php endif; ?>
                        </div>
                        
                        <div class="wish-price">
                            <span class="amount">₹<?= number_format($item['price_per_day']) ?></span>
                            <span class="period">/ day</span>
                            <?php if ($item['deposit_amount'] > 0): ?>
                                <span class="deposit">· Deposit <strong>₹<?= number_format($item['deposit_amount']) ?></strong></span>
                            <?php endif; ?>
                        </div>
                        
                        <div class="wish-btns">
                            <a href="<?= url('product.php?id=' . ($item['saree_id'])) ?>" class="btn-wish-outline">
                                View Details
                            </a>
                            <?php if ($isAvailable): ?>
                                <a href="<?= url('product.php?id=' . ($item['saree_id'])) ?>" class="btn-wish-primary">
                                    Rent Now →
                                </a>
                            <?php else: ?>
                                <span class="btn-wish-primary disabled">
                                    Unavailable
                                </span>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
        
    <?php endif; ?>
    
</div>

<?php include 'includes/footer.php'; ?>

<!-- ─── TOAST ─── -->
<div id="toast"></div>

<script>const SITE_URL = '<?= SITE_URL ?>';</script>
<script src="<?= url('js/main.js') ?>"></script>

<script>
// ─── REMOVE FROM WISHLIST ───
function removeWishlist(sareeId) {
    const card = document.getElementById('wish-' + sareeId);
    
    ajaxFetch('<?= url('ajax/toggle-wishlist.php') ?>', {
        method: 'POST',
        body: JSON.stringify({ saree_id: sareeId })
    })
    .then(r => r.json())
    .then(data => {
        if (data.success) {
            if (card) {
                card.style.transition = 'all 0.3s ease';
                card.style.transform = 'scale(0.95)';
                card.style.opacity = '0';
                setTimeout(() => {
                    card.remove();
                    showToast(data.message || 'Removed from wishlist', 'success');
                    updateWishlistCount();
                }, 300);
            } else {
                showToast(data.message || 'Removed from wishlist', 'success');
                updateWishlistCount();
            }
        } else {
            showToast(data.message || 'Unable to remove from wishlist', 'error');
        }
    })
    .catch(() => {
        showToast('Unable to remove from wishlist. Please try again.', 'error');
    });
}

// ─── UPDATE WISHLIST COUNT ───
function updateWishlistCount() {
    const remaining = document.querySelectorAll('.wish-card').length;
    const countElement = document.querySelector('.wishlist-count');
    const countText = document.querySelector('.wishlist-header-left span');
    
    if (countElement) {
        if (remaining === 0) {
            location.reload();
        } else {
            countElement.textContent = remaining + ' items saved';
        }
    }
    
    if (countText) {
        countText.textContent = '(' + remaining + ')';
    }
}

// ─── SHARE WISHLIST ───
function shareWishlist() {
    const url = window.location.href;
    
    if (navigator.share) {
        navigator.share({
            title: 'My VASTRA Wishlist',
            text: 'Check out my saree wishlist on VASTRA!',
            url: url
        }).catch(() => {});
    } else {
        // Fallback: copy to clipboard
        if (navigator.clipboard) {
            navigator.clipboard.writeText(url).then(() => {
                showToast('Link copied to clipboard!', 'success');
            }).catch(() => {
                showToast('Share: ' + url, 'info');
            });
        } else {
            showToast('Share: ' + url, 'info');
        }
    }
}

// ─── TOAST SYSTEM ───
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

// ─── AJAX FETCH HELPER ───
function ajaxFetch(url, options = {}) {
    options.headers = {
        ...options.headers,
        'Content-Type': 'application/json',
        'X-Requested-With': 'XMLHttpRequest'
    };
    return fetch(url, options);
}
</script>
</body>
</html>