<?php
require_once 'config/db.php';
require_once 'includes/auth.php';

$stmt = $pdo->prepare("SELECT * FROM sarees WHERE available = 1 ORDER BY created_at DESC LIMIT 8");
$stmt->execute();
$featured = $stmt->fetchAll();

// New Arrivals carousel — newest items, separate from the Featured grid below
$naStmt = $pdo->prepare("SELECT * FROM sarees WHERE available = 1 ORDER BY id DESC LIMIT 10");
$naStmt->execute();
$newArrivals = $naStmt->fetchAll();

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

// Hero slider content — edit this array to change slides
$heroSlides = [
    [
        'eyebrow' => 'PREMIUM SAREE RENTAL',
        'line1'   => 'Rent the',
        'line2'   => 'Tradition',
        'desc'    => 'Handpicked sarees for every occasion. Delivered to your door.',
        'cta'     => '/vastra/browse.php',
        'cta_label' => 'Browse Collection →',
        'img'     => 'https://images.pexels.com/photos/36951401/pexels-photo-36951401.jpeg?auto=compress&cs=tinysrgb&w=1600',
    ],
    [
        'eyebrow' => 'WEDDING SEASON SPECIAL',
        'line1'   => 'Bridal Elegance,',
        'line2'   => 'Without the Cost',
        'desc'    => 'Kanjivaram & Banarasi silks for your big day, starting at ₹999/day.',
        'cta'     => '/vastra/browse.php?occasion=Wedding',
        'cta_label' => 'Shop Bridal →',
        'img'     => 'https://images.pexels.com/photos/27575174/pexels-photo-27575174.jpeg?auto=compress&cs=tinysrgb&w=1600',
    ],
    [
        'eyebrow' => 'FESTIVAL READY',
        'line1'   => 'Celebrate in',
        'line2'   => 'Style',
        'desc'    => 'Fresh festive arrivals, curated for Sangeet, Pooja & Reception.',
        'cta'     => '/vastra/browse.php?occasion=Festival',
        'cta_label' => 'Explore Festive →',
        'img'     => 'https://images.pexels.com/photos/28943474/pexels-photo-28943474.jpeg?auto=compress&cs=tinysrgb&w=1600',
    ],
];
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>VASTRA™ — Rent the Tradition</title>
    <link rel="icon" type="image/svg+xml" href="/vastra/assets/favicon.svg">
    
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
        
        /* Hero Slider */
        .hero-banner-sec { background: var(--charcoal); position: relative; z-index: 1; }
        .hero-slider {
            position: relative;
            height: 85vh;
            min-height: 550px;
            overflow: hidden;
        }
        .hero-slide {
            position: absolute;
            inset: 0;
            opacity: 0;
            visibility: hidden;
            transition: opacity 0.8s ease;
            display: flex;
            align-items: center;
            padding: 0 8%;
            background-size: cover;
            background-position: center;
            background-repeat: no-repeat;
        }
        .hero-slide.active {
            opacity: 1;
            visibility: visible;
        }
        .hero-slide-overlay {
            position: absolute;
            inset: 0;
            background: linear-gradient(
                100deg,
                rgba(26,10,14,0.92) 0%,
                rgba(26,10,14,0.72) 38%,
                rgba(26,10,14,0.25) 70%,
                rgba(26,10,14,0.05) 100%
            );
            z-index: 0;
        }
        .hero-banner-content { max-width: 560px; position: relative; z-index: 1; }
        
        .hero-eyebrow-pill {
            display: inline-block;
            background: rgba(201,168,76,0.1);
            border: 1px solid rgba(201,168,76,0.3);
            color: var(--gold);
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
            color: var(--white);
            line-height: 1.08;
            margin-bottom: 20px;
            font-weight: 500;
        }
        .hero-h1 .hero-line2 {
            display: block;
            font-weight: 600;
            color: var(--white);
            font-size: 1em;
        }
        .hero-h1 em {
            color: var(--gold);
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
            background: var(--gold);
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
            background: var(--gold-light);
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
            border-color: var(--gold);
            color: var(--gold);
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
        .hcs-phone-icon { display: inline-flex; align-items: center; gap: 6px; }
        .hcs-num { color: var(--gold); font-weight: 500; }
        .hcs-book {
            background: var(--maroon);
            color: var(--gold);
            padding: 4px 12px;
            border-radius: 30px;
            font-weight: 600;
            font-size: 0.65rem;
            text-transform: uppercase;
            text-decoration: none;
        }

        /* Slider dot navigation */
        .hero-dots {
            position: absolute;
            bottom: 24px;
            left: 50%;
            transform: translateX(-50%);
            display: flex;
            gap: 10px;
            z-index: 3;
        }
        .hero-dot {
            width: 8px;
            height: 8px;
            border-radius: 50%;
            background: rgba(255,255,255,0.35);
            border: none;
            cursor: pointer;
            padding: 0;
            transition: all 0.3s;
        }
        .hero-dot.active {
            background: var(--gold);
            width: 24px;
            border-radius: 4px;
        }

        /* Slider arrows */
        .hero-arrow {
            position: absolute;
            top: 50%;
            transform: translateY(-50%);
            width: 42px;
            height: 42px;
            border-radius: 50%;
            background: rgba(255,255,255,0.1);
            border: 1px solid rgba(255,255,255,0.25);
            color: var(--white);
            cursor: pointer;
            z-index: 3;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 1rem;
            transition: all 0.25s;
        }
        .hero-arrow:hover { background: var(--gold); color: var(--charcoal); border-color: var(--gold); }
        .hero-arrow.prev { left: 24px; }
        .hero-arrow.next { right: 24px; }
        
        .hero-stats-strip {
            background: var(--white);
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
            color: var(--maroon);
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
            .hero-slider { height: 70vh; }
            .hero-slide { padding: 0 5%; }
            .hero-banner-content { text-align: center; margin: 0 auto; }
            .hero-btn-row { justify-content: center; }
            .hero-contact-strip { justify-content: center; }
            .hss-item { padding: 4px 16px; }
            .hss-sep { display: none; }
            .hero-arrow { display: none; }
        }
        
        /* Occasion Section — image tiles */
        .occasion-section {
            padding: 60px 5%;
            background: var(--white);
        }
        .sec-title {
            font-family: 'Playfair Display', serif;
            font-size: 2rem;
            text-align: center;
            color: var(--maroon);
            margin-bottom: 12px;
        }
        .sec-title::after {
            content: '';
            display: block;
            width: 56px;
            height: 3px;
            background: var(--gold);
            margin: 14px auto 0;
        }
        .sec-sub {
            text-align: center;
            color: var(--light-text);
            font-style: italic;
            font-size: 0.9rem;
            margin-bottom: 48px;
        }
        .occasion-row {
            display: flex;
            gap: 20px;
            justify-content: center;
            flex-wrap: wrap;
        }
        .occasion-card {
            display: block;
            text-decoration: none;
            width: 150px;
            position: relative;
            border-radius: 12px;
            overflow: hidden;
            height: 190px;
        }
        .occasion-card img {
            width: 100%;
            height: 100%;
            object-fit: cover;
            transition: transform 0.5s ease;
        }
        .occasion-card:hover img { transform: scale(1.08); }
        .occasion-card-overlay {
            position: absolute;
            inset: 0;
            background: linear-gradient(to top, rgba(43,18,22,0.75) 0%, rgba(43,18,22,0.05) 55%);
            display: flex;
            align-items: flex-end;
            justify-content: center;
            padding-bottom: 14px;
        }
        .oc-label { font-size: 0.78rem; font-weight: 600; color: var(--white); letter-spacing: 0.5px; }

        /* New Arrivals — horizontal scroll carousel */
        .carousel-section {
            padding: 50px 0 60px;
            background: var(--cream);
            overflow: hidden;
        }
        .carousel-head {
            display: flex;
            align-items: baseline;
            justify-content: space-between;
            padding: 0 5%;
            margin-bottom: 24px;
        }
        .carousel-head .sec-title { text-align: left; margin-bottom: 0; }
        .carousel-head .sec-title::after { margin: 10px 0 0; }
        .carousel-nav-btns { display: flex; gap: 8px; }
        .carousel-nav-btn {
            width: 38px;
            height: 38px;
            border-radius: 50%;
            border: 1px solid var(--border);
            background: var(--white);
            color: var(--maroon);
            cursor: pointer;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 1rem;
            transition: all 0.2s;
        }
        .carousel-nav-btn:hover { background: var(--maroon); color: var(--white); border-color: var(--maroon); }
        .carousel-track-wrap {
            overflow-x: auto;
            scroll-behavior: smooth;
            -ms-overflow-style: none;
            scrollbar-width: none;
            padding: 0 5% 8px;
        }
        .carousel-track-wrap::-webkit-scrollbar { display: none; }
        .carousel-track {
            display: flex;
            gap: 20px;
        }
        .carousel-card {
            flex: 0 0 220px;
            background: var(--white);
            border-radius: 14px;
            overflow: hidden;
            text-decoration: none;
            color: inherit;
            transition: transform 0.3s ease, box-shadow 0.3s ease;
            display: block;
        }
        .carousel-card:hover {
            transform: translateY(-4px);
            box-shadow: var(--shadow-lg);
        }
        .carousel-card-img { height: 270px; overflow: hidden; position: relative; background: var(--cream-dark); }
        .carousel-card-img img { width: 100%; height: 100%; object-fit: cover; transition: transform 0.5s ease; }
        .carousel-card:hover .carousel-card-img img { transform: scale(1.06); }
        .carousel-new-tag {
            position: absolute;
            top: 10px;
            left: 10px;
            background: var(--gold);
            color: var(--charcoal);
            font-size: 0.6rem;
            font-weight: 700;
            letter-spacing: 1px;
            text-transform: uppercase;
            padding: 3px 10px;
            border-radius: 20px;
        }
        .carousel-card-body { padding: 14px; }
        .carousel-card-name {
            font-family: 'Playfair Display', serif;
            font-size: 0.9rem;
            font-weight: 600;
            margin-bottom: 4px;
            white-space: nowrap;
            overflow: hidden;
            text-overflow: ellipsis;
        }
        .carousel-card-price { font-size: 0.95rem; font-weight: 700; color: var(--maroon); }
        .carousel-card-price span { font-size: 0.65rem; font-weight: 400; color: var(--light-text); }

        @media (max-width: 600px) {
            .carousel-card { flex: 0 0 170px; }
            .carousel-card-img { height: 210px; }
            .carousel-nav-btns { display: none; }
        }
        
        /* Product Grid */
        .saree-grid-pro {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(280px, 1fr));
            gap: 28px;
        }
        .saree-card-pro {
            background: var(--white);
            overflow: hidden;
            transition: all 0.35s ease;
            position: relative;
        }
        .saree-card-pro:hover {
            box-shadow: var(--shadow-lg);
        }
        .saree-card-img {
            height: 300px;
            position: relative;
            overflow: hidden;
            background: var(--cream-dark);
        }
        .saree-card-img img {
            width: 100%;
            height: 100%;
            object-fit: cover;
            transition: transform 0.6s ease;
        }
        .saree-card-pro:hover .saree-card-img img {
            transform: scale(1.06);
        }

        /* Wishlist — alone in corner, never competes with overlay */
        .wish-corner-btn {
            position: absolute;
            top: 12px;
            right: 12px;
            width: 34px;
            height: 34px;
            border-radius: 50%;
            background: rgba(255,255,255,0.92);
            border: none;
            cursor: pointer;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 14px;
            z-index: 4;
            transition: all 0.2s ease;
        }
        .wish-corner-btn:hover { background: var(--white); transform: scale(1.08); }
        .wish-corner-btn.wishlisted { color: #C53030; }

        /* Single centered overlay — one action, no competing zones */
        .card-overlay {
            position: absolute;
            inset: 0;
            background: rgba(43,18,22,0);
            display: flex;
            align-items: center;
            justify-content: center;
            opacity: 0;
            transition: all 0.3s ease;
            z-index: 2;
        }
        .saree-card-pro:hover .card-overlay {
            opacity: 1;
            background: rgba(43,18,22,0.42);
        }
        .quick-view-btn {
            padding: 10px 26px;
            background: var(--cream);
            color: var(--maroon-dark);
            border: none;
            border-radius: 30px;
            font-size: 0.68rem;
            font-weight: 600;
            letter-spacing: 1.5px;
            text-transform: uppercase;
            cursor: pointer;
            text-decoration: none;
            transform: translateY(8px);
            transition: transform 0.3s ease, background 0.2s ease;
        }
        .saree-card-pro:hover .quick-view-btn { transform: translateY(0); }
        .quick-view-btn:hover { background: var(--white); }
        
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
            z-index: 3;
        }
        .badge-premium { background: var(--charcoal); color: var(--gold); }
        .badge-popular { background: var(--maroon); color: var(--white); }
        .badge-new { background: var(--gold); color: var(--charcoal); }
        
        .saree-card-body { padding: 16px 4px; }
        .saree-card-name {
            font-family: 'Playfair Display', serif;
            font-size: 1rem;
            font-weight: 600;
            margin-bottom: 4px;
        }
        .saree-card-sub {
            font-size: 0.7rem;
            color: var(--light-text);
            margin-bottom: 12px;
        }
        .saree-card-price {
            display: flex;
            align-items: baseline;
            gap: 6px;
            margin-bottom: 14px;
        }
        .price-big { font-size: 1.2rem; font-weight: 700; color: var(--maroon); }
        .price-sm { font-size: 0.7rem; color: var(--light-text); }
        
        .btn-book {
            display: block;
            width: 100%;
            text-align: center;
            padding: 9px;
            background: var(--maroon);
            border-radius: 40px;
            font-size: 0.7rem;
            font-weight: 600;
            letter-spacing: 0.5px;
            color: var(--white);
            text-decoration: none;
            border: none;
            cursor: pointer;
        }
        .btn-book:hover {
            background: var(--maroon-dark);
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

<!-- Hero Slider -->
<section class="hero-banner-sec">
    <div class="hero-slider" id="heroSlider">
        <?php foreach ($heroSlides as $i => $slide): ?>
        <div class="hero-slide <?= $i === 0 ? 'active' : '' ?>" style="background-image: url('<?= htmlspecialchars($slide['img']) ?>');" data-slide="<?= $i ?>">
            <div class="hero-slide-overlay"></div>
            <div class="hero-banner-content">
                <div class="hero-eyebrow-pill">✦ <?= htmlspecialchars($slide['eyebrow']) ?></div>
                <h1 class="hero-h1">
                    <span class="hero-line2"><?= htmlspecialchars($slide['line1']) ?></span>
                    <em><?= htmlspecialchars($slide['line2']) ?></em>
                </h1>
                <p class="hero-p"><?= htmlspecialchars($slide['desc']) ?></p>
                <div class="hero-btn-row">
                    <a href="<?= htmlspecialchars($slide['cta']) ?>" class="hbtn-gold"><?= htmlspecialchars($slide['cta_label']) ?></a>
                    <a href="#how-it-works" class="hbtn-ghost">How It Works</a>
                </div>
                <div class="hero-contact-strip">
                    <span class="hcs-phone-icon"><svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M22 16.92v3a2 2 0 01-2.18 2 19.79 19.79 0 01-8.63-3.07 19.5 19.5 0 01-6-6 19.79 19.79 0 01-3.07-8.67A2 2 0 014.11 2h3a2 2 0 012 1.72c.127.96.362 1.903.7 2.81a2 2 0 01-.45 2.11L8.09 9.91a16 16 0 006 6l1.27-1.27a2 2 0 012.11-.45c.907.338 1.85.573 2.81.7A2 2 0 0122 16.92z"/></svg> Contact</span>
                    <span class="hcs-sep">|</span>
                    <span class="hcs-num">+91 98765 43210</span>
                    <span class="hcs-sep">|</span>
                    <a href="/vastra/browse.php" class="hcs-book">BOOK NOW</a>
                </div>
            </div>
        </div>
        <?php endforeach; ?>

        <button class="hero-arrow prev" id="heroPrev" aria-label="Previous slide">‹</button>
        <button class="hero-arrow next" id="heroNext" aria-label="Next slide">›</button>

        <div class="hero-dots" id="heroDots">
            <?php foreach ($heroSlides as $i => $slide): ?>
                <button class="hero-dot <?= $i === 0 ? 'active' : '' ?>" data-slide="<?= $i ?>" aria-label="Go to slide <?= $i + 1 ?>"></button>
            <?php endforeach; ?>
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
            <?php
            $occasionImages = [
                'Wedding'   => 'https://images.pexels.com/photos/36951401/pexels-photo-36951401.jpeg?auto=compress&cs=tinysrgb&w=400',
                'Festival'  => 'https://images.pexels.com/photos/28943474/pexels-photo-28943474.jpeg?auto=compress&cs=tinysrgb&w=400',
                'Party'     => 'https://images.pexels.com/photos/17184874/pexels-photo-17184874.jpeg?auto=compress&cs=tinysrgb&w=400',
                'Reception' => 'https://images.pexels.com/photos/35108864/pexels-photo-35108864.jpeg?auto=compress&cs=tinysrgb&w=400',
                'Casual'    => 'https://images.pexels.com/photos/5704311/pexels-photo-5704311.jpeg?auto=compress&cs=tinysrgb&w=400',
                'Sangeet'   => 'https://images.pexels.com/photos/35108853/pexels-photo-35108853.jpeg?auto=compress&cs=tinysrgb&w=400',
                'Pooja'     => 'https://images.pexels.com/photos/27575174/pexels-photo-27575174.jpeg?auto=compress&cs=tinysrgb&w=400',
            ];
            $occ = ['Wedding','Festival','Party','Reception','Casual','Sangeet','Pooja'];
            ?>
            <?php foreach ($occ as $name): ?>
            <a href="/vastra/browse.php?occasion=<?= $name ?>" class="occasion-card">
                <img src="<?= htmlspecialchars($occasionImages[$name]) ?>" alt="<?= $name ?> sarees" loading="lazy">
                <div class="occasion-card-overlay">
                    <span class="oc-label"><?= $name ?></span>
                </div>
            </a>
            <?php endforeach; ?>
        </div>
    </div>
</section>

<!-- New Arrivals Carousel -->
<?php if (!empty($newArrivals)): ?>
<section class="carousel-section">
    <div class="carousel-head">
        <div>
            <h2 class="sec-title">New Arrivals</h2>
        </div>
        <div class="carousel-nav-btns">
            <button class="carousel-nav-btn" id="carouselPrev" aria-label="Scroll left">‹</button>
            <button class="carousel-nav-btn" id="carouselNext" aria-label="Scroll right">›</button>
        </div>
    </div>
    <div class="carousel-track-wrap">
        <div class="carousel-track" id="carouselTrack">
            <?php foreach ($newArrivals as $na):
                $naImg = $na['image'];
                $naSrc = str_starts_with($naImg, 'http') ? $naImg : '/vastra/uploads/sarees/' . $naImg;
            ?>
            <a href="/vastra/product.php?id=<?= $na['id'] ?>" class="carousel-card">
                <div class="carousel-card-img">
                    <img src="<?= htmlspecialchars($naSrc) ?>" alt="<?= htmlspecialchars($na['name']) ?>" loading="lazy">
                    <span class="carousel-new-tag">New</span>
                </div>
                <div class="carousel-card-body">
                    <div class="carousel-card-name"><?= htmlspecialchars($na['name']) ?></div>
                    <div class="carousel-card-price">₹<?= number_format($na['price_per_day']) ?> <span>/ day</span></div>
                </div>
            </a>
            <?php endforeach; ?>
        </div>
    </div>
</section>
<?php endif; ?>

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

                        <button class="wish-corner-btn <?= $isWished ? 'wishlisted' : '' ?>" onclick="event.preventDefault(); toggleWishlist(<?= $saree['id'] ?>, this)" title="<?= $isWished ? 'Remove from wishlist' : 'Add to wishlist' ?>">
                            <?= $isWished ? '❤️' : '🤍' ?>
                        </button>

                        <div class="card-overlay">
                            <a href="/vastra/product.php?id=<?= $saree['id'] ?>" class="quick-view-btn">Quick View</a>
                        </div>
                    </div>
                    <div class="saree-card-body">
                        <div class="saree-card-name"><?= htmlspecialchars($saree['name']) ?></div>
                        <div class="saree-card-sub"><?= htmlspecialchars($saree['occasion']) ?> • <?= htmlspecialchars($saree['fabric']) ?></div>
                        <div class="saree-card-price">
                            <span class="price-big">₹<?= number_format($saree['price_per_day']) ?></span>
                            <span class="price-sm">/ day</span>
                        </div>
                        <a href="/vastra/product.php?id=<?= $saree['id'] ?>" class="btn-book">Rent Now →</a>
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

// ── Hero Slider ──
(function () {
    const slides = document.querySelectorAll('.hero-slide');
    const dots   = document.querySelectorAll('.hero-dot');
    const prevBtn = document.getElementById('heroPrev');
    const nextBtn = document.getElementById('heroNext');
    if (!slides.length) return;

    let current = 0;
    let timer = null;
    const AUTO_MS = 5000;

    function goTo(index) {
        slides[current].classList.remove('active');
        dots[current] && dots[current].classList.remove('active');
        current = (index + slides.length) % slides.length;
        slides[current].classList.add('active');
        dots[current] && dots[current].classList.add('active');
    }

    function next() { goTo(current + 1); }
    function prev() { goTo(current - 1); }

    function startAuto() {
        stopAuto();
        timer = setInterval(next, AUTO_MS);
    }
    function stopAuto() {
        if (timer) clearInterval(timer);
    }

    nextBtn && nextBtn.addEventListener('click', () => { next(); startAuto(); });
    prevBtn && prevBtn.addEventListener('click', () => { prev(); startAuto(); });
    dots.forEach((dot, i) => dot.addEventListener('click', () => { goTo(i); startAuto(); }));

    const sliderEl = document.getElementById('heroSlider');
    if (sliderEl) {
        sliderEl.addEventListener('mouseenter', stopAuto);
        sliderEl.addEventListener('mouseleave', startAuto);
    }

    startAuto();
})();

// ── New Arrivals Carousel ──
(function () {
    const track = document.getElementById('carouselTrack');
    const prevBtn = document.getElementById('carouselPrev');
    const nextBtn = document.getElementById('carouselNext');
    if (!track) return;

    const scrollWrap = track.parentElement;
    const scrollAmount = 480;

    nextBtn && nextBtn.addEventListener('click', () => {
        scrollWrap.scrollBy({ left: scrollAmount, behavior: 'smooth' });
    });
    prevBtn && prevBtn.addEventListener('click', () => {
        scrollWrap.scrollBy({ left: -scrollAmount, behavior: 'smooth' });
    });
})();
</script>
</body>
</html>