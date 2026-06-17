<?php
require_once 'config/db.php';
require_once 'includes/auth.php';

$stmt = $pdo->prepare("SELECT * FROM sarees WHERE available = 1 ORDER BY created_at DESC LIMIT 8");
$stmt->execute();
$featured = $stmt->fetchAll();

// Get wishlist status for current user
$wishlisted = [];
if (isset($_SESSION['user_id'])) {
    try {
        $wStmt = $pdo->prepare("SELECT saree_id FROM wishlist WHERE user_id = ?");
        $wStmt->execute([$_SESSION['user_id']]);
        $wishlisted = array_column($wStmt->fetchAll(), 'saree_id');
    } catch(Exception $e) {}
}

$sareeSVGs = [
    ['#8B2F3F', '#C9A84C', '#6B1F2A'],
    ['#2C3E7A', '#E2C97E', '#1a2550'],
    ['#276749', '#C9A84C', '#1a4230'],
    ['#744210', '#C9A84C', '#4a2800'],
    ['#553C9A', '#E2C97E', '#3a2870'],
    ['#6B2737', '#C9A84C', '#4a1525'],
];
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>VASTRA™ — Rent the Tradition</title>
    
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Playfair+Display:ital,wght@0,400;0,500;0,600;0,700;0,800;1,400;1,500;1,600;1,700&family=DM+Sans:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    
    <link rel="stylesheet" href="/vastra/css/style.css">
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        
        body {
            font-family: 'DM Sans', sans-serif;
            background: #fff;
            color: #2C2C2C;
        }
        
        /* Hero Banner */
        .hero-banner-sec { background: #0a0a0a; position: relative; z-index: 1; }
        .hero-banner-wrap {
            position: relative;
            height: 85vh;
            min-height: 550px;
            overflow: hidden;
        }
        .hero-banner-img {
            width: 100%; height: 100%;
            object-fit: cover;
            object-position: center 30%;
            display: block;
            opacity: 0.85;
        }
        .hero-banner-overlay {
            position: absolute;
            inset: 0;
            background: linear-gradient(95deg, rgba(10,10,10,0.92) 0%, rgba(10,10,10,0.65) 45%, rgba(10,10,10,0.2) 70%, rgba(10,10,10,0.05) 100%);
            display: flex;
            align-items: center;
            padding: 0 8%;
        }
        .hero-banner-content { max-width: 560px; }
        
        .hero-eyebrow-pill {
            display: inline-block;
            background: rgba(201,168,76,0.1);
            border: 1px solid rgba(201,168,76,0.3);
            color: #C9A84C;
            padding: 6px 18px;
            border-radius: 40px;
            font-size: 0.7rem;
            letter-spacing: 3px;
            text-transform: uppercase;
            font-weight: 500;
            margin-bottom: 24px;
        }
        
        .hero-h1 {
            font-family: 'Playfair Display', serif;
            font-size: clamp(2.8rem, 5vw, 4.5rem);
            color: #fff;
            line-height: 1.08;
            margin-bottom: 20px;
            font-weight: 500;
        }
        .hero-h1 .hero-line2 {
            display: block;
            font-weight: 600;
            color: #fff;
            font-size: 1em;
        }
        .hero-h1 em {
            color: #C9A84C;
            font-style: italic;
            display: block;
            font-size: 1.05em;
        }
        
        .hero-p {
            color: rgba(255,255,255,0.65);
            font-size: 0.95rem;
            line-height: 1.7;
            margin-bottom: 32px;
        }
        
        .hero-btn-row {
            display: flex;
            gap: 16px;
            margin-bottom: 36px;
            flex-wrap: wrap;
        }
        .hbtn-gold {
            background: #C9A84C;
            color: #111;
            padding: 12px 30px;
            border-radius: 40px;
            font-weight: 600;
            font-size: 0.75rem;
            letter-spacing: 1.5px;
            text-transform: uppercase;
            transition: all 0.3s;
            display: inline-block;
            text-decoration: none;
        }
        .hbtn-gold:hover {
            background: #d4b85c;
            transform: translateY(-2px);
        }
        .hbtn-ghost {
            border: 1.5px solid rgba(255,255,255,0.35);
            background: transparent;
            color: rgba(255,255,255,0.85);
            padding: 12px 30px;
            border-radius: 40px;
            font-weight: 500;
            font-size: 0.75rem;
            letter-spacing: 1.5px;
            text-transform: uppercase;
            transition: all 0.3s;
            display: inline-block;
            text-decoration: none;
        }
        .hbtn-ghost:hover {
            border-color: #C9A84C;
            color: #C9A84C;
            transform: translateY(-2px);
        }
        
        .hero-contact-strip {
            display: inline-flex;
            align-items: center;
            gap: 16px;
            background: rgba(255,255,255,0.05);
            border: 1px solid rgba(255,255,255,0.1);
            backdrop-filter: blur(10px);
            padding: 8px 20px;
            border-radius: 40px;
            font-size: 0.75rem;
            color: rgba(255,255,255,0.6);
        }
        .hcs-sep { color: rgba(255,255,255,0.2); }
        .hcs-num { color: #C9A84C; font-weight: 500; }
        .hcs-book {
            background: #6B1F2A;
            color: #C9A84C;
            padding: 4px 12px;
            border-radius: 30px;
            font-weight: 600;
            font-size: 0.65rem;
            text-transform: uppercase;
            text-decoration: none;
        }
        
        .hero-stats-strip {
            background: #fff;
            border-bottom: 1px solid #eee;
            display: flex;
            justify-content: center;
            padding: 14px 5%;
            flex-wrap: wrap;
        }
        .hss-item {
            display: flex;
            flex-direction: column;
            align-items: center;
            padding: 4px 40px;
        }
        .hss-num {
            font-family: 'Playfair Display', serif;
            font-size: 1.5rem;
            font-weight: 600;
            color: #6B1F2A;
        }
        .hss-lbl {
            font-size: 0.65rem;
            color: #888;
            text-transform: uppercase;
            letter-spacing: 1px;
            margin-top: 4px;
        }
        .hss-sep { width: 1px; height: 30px; background: #e0e0e0; }
        
        @media (max-width: 768px) {
            .hero-banner-wrap { height: 70vh; }
            .hero-banner-overlay { padding: 0 5%; }
            .hero-banner-content { text-align: center; }
            .hero-btn-row { justify-content: center; }
            .hero-contact-strip { justify-content: center; }
            .hss-item { padding: 4px 16px; }
            .hss-sep { display: none; }
        }
        
        /* Occasion Section */
        .occasion-section {
            padding: 60px 5%;
            background: #fff;
        }
        .sec-title {
            font-family: 'Playfair Display', serif;
            font-size: 2rem;
            text-align: center;
            color: #6B1F2A;
            margin-bottom: 12px;
        }
        .sec-title::after {
            content: '';
            display: block;
            width: 56px;
            height: 3px;
            background: #C9A84C;
            margin: 14px auto 0;
        }
        .sec-sub {
            text-align: center;
            color: #7A6A5A;
            font-style: italic;
            font-size: 0.9rem;
            margin-bottom: 48px;
        }
        .occasion-row {
            display: flex;
            gap: 24px;
            justify-content: center;
            flex-wrap: wrap;
        }
        .occasion-card {
            display: flex;
            flex-direction: column;
            align-items: center;
            gap: 10px;
            text-decoration: none;
            width: 90px;
        }
        .oc-img-circle {
            width: 80px;
            height: 80px;
            border-radius: 50%;
            overflow: hidden;
            border: 2px solid #f0e8e0;
            background: #f9f3ee;
        }
        .oc-img-circle svg { width: 100%; height: 100%; }
        .occasion-card:hover .oc-img-circle { border-color: #6B1F2A; }
        .oc-label { font-size: 0.75rem; font-weight: 600; color: #4A3728; }
        
        /* Product Grid */
        .saree-grid-pro {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(280px, 1fr));
            gap: 28px;
        }
        .saree-card-pro {
            background: #fff;
            border-radius: 20px;
            overflow: hidden;
            box-shadow: 0 4px 20px rgba(0,0,0,0.05);
            transition: all 0.3s;
            position: relative;
            border: 1px solid #eee;
        }
        .saree-card-pro:hover {
            transform: translateY(-6px);
            box-shadow: 0 12px 30px rgba(0,0,0,0.1);
            border-color: #C9A84C;
        }
        .saree-card-img {
            height: 300px;
            position: relative;
            overflow: hidden;
            background: #f5f5f5;
        }
        .saree-card-img img {
            width: 100%;
            height: 100%;
            object-fit: cover;
            transition: transform 0.5s;
        }
        .saree-card-pro:hover .saree-card-img img {
            transform: scale(1.05);
        }
        
        /* Card Action Icons - Top Right */
        .card-action-icons {
            position: absolute;
            top: 12px;
            right: 12px;
            display: flex;
            flex-direction: column;
            gap: 8px;
            z-index: 4;
            opacity: 0;
            transform: translateX(10px);
            transition: all 0.25s ease;
        }
        .saree-card-pro:hover .card-action-icons {
            opacity: 1;
            transform: translateX(0);
        }
        .card-icon-btn {
            width: 36px;
            height: 36px;
            border-radius: 50%;
            background: #fff;
            border: none;
            cursor: pointer;
            display: flex;
            align-items: center;
            justify-content: center;
            box-shadow: 0 2px 8px rgba(0,0,0,0.12);
            transition: all 0.2s ease;
            text-decoration: none;
            color: #4A3728;
            font-size: 1rem;
        }
        .card-icon-btn:hover {
            background: #6B1F2A;
            color: #fff;
            transform: scale(1.05);
        }
        .card-icon-btn.wishlisted {
            background: #FFF5F5;
            color: #e53e3e;
        }
        .card-icon-btn.wishlisted:hover {
            background: #e53e3e;
            color: #fff;
        }
        
        .saree-badge-pro {
            position: absolute;
            top: 12px;
            left: 12px;
            padding: 4px 12px;
            border-radius: 30px;
            font-size: 0.6rem;
            font-weight: 600;
            letter-spacing: 1px;
            text-transform: uppercase;
            z-index: 2;
        }
        .badge-premium { background: #1a1a1a; color: #C9A84C; }
        .badge-popular { background: #6B1F2A; color: #fff; }
        .badge-new { background: #C9A84C; color: #1a1a1a; }
        
        .saree-card-body { padding: 16px; }
        .saree-card-name {
            font-family: 'Playfair Display', serif;
            font-size: 1rem;
            font-weight: 600;
            margin-bottom: 4px;
        }
        .saree-card-sub {
            font-size: 0.7rem;
            color: #888;
            margin-bottom: 12px;
        }
        .saree-card-price {
            display: flex;
            align-items: baseline;
            gap: 6px;
            margin-bottom: 14px;
        }
        .price-big { font-size: 1.2rem; font-weight: 700; color: #6B1F2A; }
        .price-sm { font-size: 0.7rem; color: #999; }
        
        .saree-card-btns {
            display: flex;
            gap: 10px;
        }
        .btn-view {
            flex: 1;
            text-align: center;
            padding: 8px;
            border: 1px solid #C9A84C;
            border-radius: 40px;
            font-size: 0.7rem;
            font-weight: 600;
            color: #6B1F2A;
            text-decoration: none;
            background: transparent;
        }
        .btn-view:hover {
            background: #C9A84C;
            color: #1a1a1a;
        }
        .btn-book {
            flex: 1;
            text-align: center;
            padding: 8px;
            background: #6B1F2A;
            border-radius: 40px;
            font-size: 0.7rem;
            font-weight: 600;
            color: #fff;
            text-decoration: none;
        }
        .btn-book:hover {
            background: #4A1520;
        }
        
        /* How It Works */
        .steps-grid-pro {
            display: grid;
            grid-template-columns: repeat(4, 1fr);
            gap: 20px;
            margin-top: 40px;
        }
        .step-pro {
            text-align: center;
            padding: 0 16px;
        }
        .step-circle {
            width: 70px;
            height: 70px;
            border-radius: 50%;
            background: #fff;
            border: 2px solid #C9A84C;
            display: flex;
            align-items: center;
            justify-content: center;
            margin: 0 auto 16px;
            font-size: 1.6rem;
        }
        .step-num {
            font-size: 0.65rem;
            color: #C9A84C;
            font-weight: 700;
            letter-spacing: 1.5px;
            margin-bottom: 8px;
        }
        .step-title {
            font-size: 1rem;
            font-weight: 600;
            margin-bottom: 6px;
        }
        .step-desc { font-size: 0.75rem; color: #888; line-height: 1.5; }
        
        /* Why Section */
        .why-section {
            background: linear-gradient(135deg, #1a0a0e, #3E1F1F);
            padding: 60px 5%;
        }
        .why-grid-pro {
            display: grid;
            grid-template-columns: repeat(4, 1fr);
            gap: 24px;
            margin-top: 40px;
        }
        .why-card-pro {
            background: rgba(255,255,255,0.04);
            border: 1px solid rgba(201,168,76,0.15);
            border-radius: 16px;
            padding: 28px 20px;
            text-align: center;
        }
        .why-icon-pro { font-size: 2rem; margin-bottom: 12px; }
        .why-title { font-family: 'Playfair Display', serif; color: #C9A84C; font-size: 0.9rem; font-weight: 600; }
        .why-desc { font-size: 0.75rem; color: rgba(255,255,255,0.5); line-height: 1.5; margin-top: 8px; }
        
        /* Testimonials */
        .testimonial-grid-pro {
            display: grid;
            grid-template-columns: repeat(3, 1fr);
            gap: 24px;
            margin-top: 40px;
        }
        .testimonial-pro {
            background: #fff;
            border-radius: 16px;
            padding: 24px;
            box-shadow: 0 4px 20px rgba(0,0,0,0.05);
        }
        .test-text {
            font-style: italic;
            color: #666;
            font-size: 0.85rem;
            line-height: 1.6;
            margin-bottom: 16px;
        }
        .test-author { display: flex; align-items: center; gap: 12px; }
        .test-avatar {
            width: 40px;
            height: 40px;
            border-radius: 50%;
            background: linear-gradient(135deg, #6B1F2A, #C9A84C);
            color: #fff;
            display: flex;
            align-items: center;
            justify-content: center;
            font-weight: 600;
        }
        .test-name { font-weight: 600; font-size: 0.85rem; }
        .test-loc { font-size: 0.7rem; color: #999; }
        
        @media (max-width: 900px) {
            .steps-grid-pro { grid-template-columns: repeat(2, 1fr); }
            .why-grid-pro { grid-template-columns: repeat(2, 1fr); }
            .testimonial-grid-pro { grid-template-columns: 1fr; }
            .saree-grid-pro { grid-template-columns: repeat(2, 1fr); gap: 16px; }
            .saree-card-img { height: 220px; }
        }
        @media (max-width: 600px) {
            .steps-grid-pro { grid-template-columns: 1fr; }
            .why-grid-pro { grid-template-columns: 1fr; }
            .saree-grid-pro { grid-template-columns: 1fr; }
        }
    </style>
</head>
<body>

<?php include 'includes/navbar.php'; ?>

<!-- Hero Banner -->
<section class="hero-banner-sec">
    <div class="hero-banner-wrap">
        <img src="/vastra/assets/hero-banner.jpg" alt="VASTRA Premium Sarees" class="hero-banner-img" onerror="this.style.display='none'">
        <div class="hero-banner-overlay">
            <div class="hero-banner-content">
                <div class="hero-eyebrow-pill">✦ PREMIUM SAREE RENTAL</div>
                <h1 class="hero-h1">
                    <span class="hero-line2">Rent the</span>
                    <em>Tradition</em>
                </h1>
                <p class="hero-p">Handpicked sarees for every occasion. Delivered to your door.</p>
                <div class="hero-btn-row">
                    <a href="/vastra/browse.php" class="hbtn-gold">Browse Collection →</a>
                    <a href="#how-it-works" class="hbtn-ghost">How It Works</a>
                </div>
                <div class="hero-contact-strip">
                    <span>📞 Contact</span>
                    <span class="hcs-sep">|</span>
                    <span class="hcs-num">+91 98765 43210</span>
                    <span class="hcs-sep">|</span>
                    <a href="/vastra/browse.php" class="hcs-book">BOOK NOW</a>
                </div>
            </div>
        </div>
    </div>
</section>

<!-- Stats Bar -->
<div class="hero-stats-strip">
    <div class="hss-item"><span class="hss-num">500+</span><span class="hss-lbl">Premium Sarees</span></div>
    <div class="hss-sep"></div>
    <div class="hss-item"><span class="hss-num">₹299</span><span class="hss-lbl">Starting / day</span></div>
    <div class="hss-sep"></div>
    <div class="hss-item"><span class="hss-num">1000+</span><span class="hss-lbl">Happy Customers</span></div>
    <div class="hss-sep"></div>
    <div class="hss-item"><span class="hss-num">100%</span><span class="hss-lbl">Refundable Deposit</span></div>
</div>

<!-- Shop by Occasion -->
<section class="occasion-section">
    <div class="section-center">
        <h2 class="sec-title">Shop by Occasion</h2>
        <p class="sec-sub">What are you dressing up for?</p>
        <div class="occasion-row">
            <?php $occ = ['Wedding','Festival','Party','Reception','Casual','Sangeet','Pooja']; ?>
            <?php foreach ($occ as $name): ?>
            <a href="/vastra/browse.php?occasion=<?= $name ?>" class="occasion-card">
                <div class="oc-img-circle">
                    <svg viewBox="0 0 88 88" xmlns="http://www.w3.org/2000/svg">
                        <circle cx="44" cy="44" r="44" fill="#6B1F2A"/>
                        <circle cx="44" cy="36" r="5" fill="#C9A84C"/>
                        <text x="44" y="73" text-anchor="middle" fill="#C9A84C" font-size="7" font-family="Georgia,serif"><?= strtoupper(substr($name,0,4)) ?></text>
                    </svg>
                </div>
                <span class="oc-label"><?= $name ?></span>
            </a>
            <?php endforeach; ?>
        </div>
    </div>
</section>

<!-- Featured Sarees -->
<section class="section" style="background:#fff; padding:60px 5%;">
    <div class="section-center">
        <h2 class="sec-title">Featured Sarees</h2>
        <p class="sec-sub">Curated picks for the season</p>
        
        <?php if (empty($featured)): ?>
            <div class="empty-state" style="text-align:center; padding:60px;">
                <div class="empty-icon">🥻</div>
                <p>No sarees added yet.</p>
            </div>
        <?php else: ?>
            <div class="saree-grid-pro">
                <?php foreach ($featured as $i => $saree):
                    $img = $saree['image'];
                    $src = str_starts_with($img, 'http') ? $img : '/vastra/uploads/sarees/' . $img;
                    $isWished = in_array($saree['id'], $wishlisted);
                ?>
                <div class="saree-card-pro" id="wish-card-<?= $saree['id'] ?>">
                    <div class="saree-card-img">
                        <img src="<?= htmlspecialchars($src) ?>" alt="<?= htmlspecialchars($saree['name']) ?>">
                        <?php if ($saree['badge']): ?>
                            <span class="saree-badge-pro badge-<?= strtolower($saree['badge']) ?>"><?= htmlspecialchars($saree['badge']) ?></span>
                        <?php endif; ?>
                        
                        <!-- Action Icons -->
                        <div class="card-action-icons">
                            <button class="card-icon-btn wishlist-icon <?= $isWished ? 'wishlisted' : '' ?>" onclick="event.preventDefault(); toggleWishlist(<?= $saree['id'] ?>, this)" title="Add to Wishlist">
                                <?= $isWished ? '❤️' : '🤍' ?>
                            </button>
                            <a href="/vastra/availability.php?id=<?= $saree['id'] ?>" class="card-icon-btn" title="Check Availability" onclick="event.stopPropagation();">
                                🗓️
                            </a>
                        </div>
                    </div>
                    <div class="saree-card-body">
                        <div class="saree-card-name"><?= htmlspecialchars($saree['name']) ?></div>
                        <div class="saree-card-sub"><?= htmlspecialchars($saree['occasion']) ?> • <?= htmlspecialchars($saree['fabric']) ?></div>
                        <div class="saree-card-price">
                            <span class="price-big">₹<?= number_format($saree['price_per_day']) ?></span>
                            <span class="price-sm">/ day</span>
                        </div>
                        <div class="saree-card-btns">
                            <a href="/vastra/product.php?id=<?= $saree['id'] ?>" class="btn-view">View Details</a>
                            <a href="/vastra/product.php?id=<?= $saree['id'] ?>" class="btn-book">Rent Now →</a>
                        </div>
                    </div>
                </div>
                <?php endforeach; ?>
            </div>
            <div style="text-align:center; margin-top:40px;">
                <a href="/vastra/browse.php" class="hbtn-gold">View All Sarees →</a>
            </div>
        <?php endif; ?>
    </div>
</section>

<!-- How It Works -->
<section class="section" id="how-it-works" style="background:#FAFAFA; padding:60px 5%;">
    <div class="section-center">
        <h2 class="sec-title">How It Works</h2>
        <p class="sec-sub">Rent your dream saree in 4 simple steps</p>
        <div class="steps-grid-pro">
            <div class="step-pro"><div class="step-circle">🔍</div><div class="step-num">STEP 01</div><div class="step-title">Browse</div><p class="step-desc">Explore our curated collection</p></div>
            <div class="step-pro"><div class="step-circle">📅</div><div class="step-num">STEP 02</div><div class="step-title">Select Dates</div><p class="step-desc">Pick rental start & end dates</p></div>
            <div class="step-pro"><div class="step-circle">💳</div><div class="step-num">STEP 03</div><div class="step-title">Book & Pay</div><p class="step-desc">Pay rental + refundable deposit</p></div>
            <div class="step-pro"><div class="step-circle">🔄</div><div class="step-num">STEP 04</div><div class="step-title">Return</div><p class="step-desc">Return & get deposit back</p></div>
        </div>
    </div>
</section>

<!-- Why VASTRA -->
<section class="why-section">
    <div class="section-center">
        <h2 class="sec-title sec-title-gold" style="color:#C9A84C;">Why VASTRA™?</h2>
        <p class="sec-sub sec-sub-light" style="color:rgba(255,255,255,0.5);">More than a rental — an experience</p>
        <div class="why-grid-pro">
            <div class="why-card-pro"><div class="why-icon-pro">🥻</div><div class="why-title">Premium Quality</div><p class="why-desc">Dry-cleaned & inspected before each rental</p></div>
            <div class="why-card-pro"><div class="why-icon-pro">💰</div><div class="why-title">Save Up to 90%</div><p class="why-desc">Wear premium sarees at affordable prices</p></div>
            <div class="why-card-pro"><div class="why-icon-pro">🚚</div><div class="why-title">Free Delivery</div><p class="why-desc">Delivered to your door, free return pickup</p></div>
            <div class="why-card-pro"><div class="why-icon-pro">🔒</div><div class="why-title">Secure Deposit</div><p class="why-desc">100% refundable after safe return</p></div>
        </div>
    </div>
</section>

<!-- Testimonials -->
<section class="section" style="background:#F5EDE0; padding:60px 5%;">
    <div class="section-center">
        <h2 class="sec-title">What Our Customers Say</h2>
        <p class="sec-sub">Real experiences from real women</p>
        <div class="testimonial-grid-pro">
            <div class="testimonial-pro"><p class="test-text">"Absolutely stunning saree! Saved ₹25,000 by renting. Will definitely rent again."</p><div class="test-author"><div class="test-avatar">P</div><div><div class="test-name">Priya R.</div><div class="test-loc">Chennai</div></div></div></div>
            <div class="testimonial-pro"><p class="test-text">"The saree arrived perfectly packed. Quality exceeded my expectations!"</p><div class="test-author"><div class="test-avatar">M</div><div><div class="test-name">Meena S.</div><div class="test-loc">Coimbatore</div></div></div></div>
            <div class="testimonial-pro"><p class="test-text">"Rented 3 sarees for 3 functions. Everyone thought I bought them!"</p><div class="test-author"><div class="test-avatar">A</div><div><div class="test-name">Ananya K.</div><div class="test-loc">Puducherry</div></div></div></div>
        </div>
    </div>
</section>

<?php include 'includes/footer.php'; ?>
<div id="toast"></div>
<script src="/vastra/js/main.js"></script>
<script>
function toggleWishlist(sareeId, btn) {
    fetch('/vastra/ajax/toggle-wishlist.php', {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify({ saree_id: sareeId })
    })
    .then(r => r.json())
    .then(data => {
        if (data.success) {
            if (data.wishlisted) {
                btn.innerHTML = '❤️';
                btn.classList.add('wishlisted');
            } else {
                btn.innerHTML = '🤍';
                btn.classList.remove('wishlisted');
            }
            if (typeof showToast === 'function') showToast(data.message);
        }
    });
}
</script>
</body>
</html>