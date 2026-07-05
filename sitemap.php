<?php
require_once 'config/db.php';
require_once 'includes/auth.php';

$page_title = 'Sitemap — VASTRA™';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Sitemap — VASTRA™</title>
    <link rel="icon" type="image/svg+xml" href="<?= asset("favicon.svg") ?>">
    
    <link href="https://fonts.googleapis.com/css2?family=Playfair+Display:ital,wght@0,400;0,500;0,600;0,700;0,800;1,400;1,500;1,600;1,700&family=DM+Sans:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="<?= url("css/style.css") ?>">
    
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }
        
        body {
            background: #FAF8F5;
            font-family: 'DM Sans', sans-serif;
            color: #1A1A1A;
        }
        
        .sitemap-page {
            max-width: 1100px;
            margin: 0 auto;
            padding: 32px 24px 60px;
        }
        
        /* ── Breadcrumb ── */
        .breadcrumb {
            font-size: 13px;
            color: #8A7A6A;
            margin-bottom: 24px;
        }
        .breadcrumb a {
            color: #6B1F2A;
            text-decoration: none;
        }
        .breadcrumb a:hover {
            text-decoration: underline;
        }
        .breadcrumb span {
            margin: 0 6px;
            color: #C9A84C;
        }
        
        /* ── Header ── */
        .sitemap-header {
            margin-bottom: 32px;
            padding-bottom: 24px;
            border-bottom: 2px solid #E8E2DA;
        }
        .sitemap-header h1 {
            font-family: 'Playfair Display', serif;
            font-size: 32px;
            font-weight: 600;
            color: #3E1F1F;
            letter-spacing: -0.5px;
        }
        .sitemap-header p {
            font-size: 14px;
            color: #8A7A6A;
            margin-top: 4px;
        }
        
        /* ── Sitemap Grid ── */
        .sitemap-grid {
            display: grid;
            grid-template-columns: repeat(4, 1fr);
            gap: 32px;
            background: #FFFFFF;
            border-radius: 8px;
            padding: 40px 48px;
            border: 1px solid #E8E2DA;
        }
        
        .sitemap-col h2 {
            font-family: 'Playfair Display', serif;
            font-size: 16px;
            color: #3E1F1F;
            margin-bottom: 16px;
            padding-bottom: 8px;
            border-bottom: 2px solid #C9A84C;
            display: inline-block;
        }
        
        .sitemap-col ul {
            list-style: none;
            padding: 0;
        }
        .sitemap-col ul li {
            margin-bottom: 8px;
        }
        .sitemap-col ul li a {
            color: #4A3A2A;
            text-decoration: none;
            font-size: 14px;
            transition: all 0.2s ease;
            display: inline-flex;
            align-items: center;
            gap: 6px;
        }
        .sitemap-col ul li a:hover {
            color: #C9A84C;
            transform: translateX(4px);
        }
        .sitemap-col ul li a .arrow {
            color: #C9A84C;
            font-size: 12px;
            opacity: 0;
            transition: opacity 0.2s ease;
        }
        .sitemap-col ul li a:hover .arrow {
            opacity: 1;
        }
        
        /* ── Back to Top ── */
        .back-top {
            text-align: center;
            margin-top: 32px;
        }
        .back-top a {
            display: inline-flex;
            align-items: center;
            gap: 8px;
            color: #8A7A6A;
            text-decoration: none;
            font-size: 13px;
            transition: color 0.2s;
        }
        .back-top a:hover {
            color: #6B1F2A;
        }
        
        /* ── Responsive ── */
        @media (max-width: 992px) {
            .sitemap-grid {
                grid-template-columns: repeat(2, 1fr);
                gap: 28px;
            }
        }
        
        @media (max-width: 768px) {
            .sitemap-page {
                padding: 24px 16px 48px;
            }
            .sitemap-header h1 {
                font-size: 26px;
            }
            .sitemap-grid {
                padding: 28px 20px;
                gap: 24px;
            }
        }
        
        @media (max-width: 600px) {
            .sitemap-grid {
                grid-template-columns: 1fr;
                gap: 20px;
                padding: 20px 16px;
            }
            .sitemap-header h1 {
                font-size: 22px;
            }
            .sitemap-col h2 {
                font-size: 15px;
            }
            .sitemap-col ul li a {
                font-size: 13px;
            }
        }
        
        @media (max-width: 480px) {
            .sitemap-page {
                padding: 16px 12px 32px;
            }
            .breadcrumb {
                font-size: 12px;
            }
            .sitemap-grid {
                padding: 16px 12px;
            }
        }
        
        @media print {
            .breadcrumb,
            .back-top {
                display: none !important;
            }
            .sitemap-grid {
                border: none;
                padding: 0;
            }
            .sitemap-page {
                padding: 20px;
            }
        }
    </style>
</head>
<body>

<?php include 'includes/navbar.php'; ?>

<div class="sitemap-page">

    <!-- Breadcrumb -->
    <div class="breadcrumb">
        <a href="<?= url("index.php") ?>">Home</a>
        <span>›</span>
        <span>Sitemap</span>
    </div>

    <!-- Header -->
    <div class="sitemap-header">
        <h1>Sitemap</h1>
        <p>Navigate through all pages on VASTRA™</p>
    </div>

    <!-- Sitemap Grid -->
    <div class="sitemap-grid">
        
        <!-- Column 1: Main Pages -->
        <div class="sitemap-col">
            <h2>Main</h2>
            <ul>
                <li><a href="<?= url("index.php") ?>">Home <span class="arrow">→</span></a></li>
                <li><a href="<?= url("browse.php") ?>">Browse Sarees <span class="arrow">→</span></a></li>
                <li><a href="<?= url("new-arrivals.php") ?>">New Arrivals <span class="arrow">→</span></a></li>
                <li><a href="<?= url("how-it-works.php") ?>">How It Works <span class="arrow">→</span></a></li>
                <li><a href="<?= url("about.php") ?>">About Us <span class="arrow">→</span></a></li>
                <li><a href="<?= url("contact.php") ?>">Contact Us <span class="arrow">→</span></a></li>
            </ul>
        </div>
        
        <!-- Column 2: Shop by Occasion -->
        <div class="sitemap-col">
            <h2>Shop by Occasion</h2>
            <ul>
                <li><a href="<?= url("browse.php?occasion=Wedding") ?>">Wedding <span class="arrow">→</span></a></li>
                <li><a href="<?= url("browse.php?occasion=Festival") ?>">Festival <span class="arrow">→</span></a></li>
                <li><a href="<?= url("browse.php?occasion=Party") ?>">Party <span class="arrow">→</span></a></li>
                <li><a href="<?= url("browse.php?occasion=Reception") ?>">Reception <span class="arrow">→</span></a></li>
                <li><a href="<?= url("browse.php?occasion=Casual") ?>">Casual <span class="arrow">→</span></a></li>
                <li><a href="<?= url("browse.php?occasion=Sangeet") ?>">Sangeet <span class="arrow">→</span></a></li>
                <li><a href="<?= url("browse.php?occasion=Pooja") ?>">Pooja <span class="arrow">→</span></a></li>
            </ul>
        </div>
        
        <!-- Column 3: Account -->
        <div class="sitemap-col">
            <h2>Account</h2>
            <ul>
                <li><a href="<?= url("login.php") ?>">Login <span class="arrow">→</span></a></li>
                <li><a href="<?= url("register.php") ?>">Register <span class="arrow">→</span></a></li>
                <li><a href="<?= url("profile.php") ?>">My Profile <span class="arrow">→</span></a></li>
                <li><a href="<?= url("my-rentals.php") ?>">My Rentals <span class="arrow">→</span></a></li>
                <li><a href="<?= url("wishlist.php") ?>">Wishlist <span class="arrow">→</span></a></li>
                <li><a href="<?= url("cart.php") ?>">Cart <span class="arrow">→</span></a></li>
                <li><a href="<?= url("checkout.php") ?>">Checkout <span class="arrow">→</span></a></li>
            </ul>
        </div>
        
        <!-- Column 4: Support & Legal -->
        <div class="sitemap-col">
            <h2>Support &amp; Legal</h2>
            <ul>
                <li><a href="<?= url("faq.php") ?>">FAQ <span class="arrow">→</span></a></li>
                <li><a href="<?= url("contact.php") ?>">Contact Support <span class="arrow">→</span></a></li>
                <li><a href="<?= url("returns-policy.php") ?>">Returns Policy <span class="arrow">→</span></a></li>
                <li><a href="<?= url("privacy-policy.php") ?>">Privacy Policy <span class="arrow">→</span></a></li>
                <li><a href="<?= url("terms.php") ?>">Terms &amp; Conditions <span class="arrow">→</span></a></li>
                <li><a href="<?= url("sitemap.php") ?>">Sitemap <span class="arrow">→</span></a></li>
            </ul>
        </div>
        
    </div>

    <!-- Back to Top -->
    <div class="back-top">
        <a href="#top">
            <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M12 19V5M5 12l7-7 7 7"/></svg>
            Back to Top
        </a>
    </div>

</div>

<?php include 'includes/footer.php'; ?>
<div id="toast"></div>
<script>const SITE_URL = '<?= SITE_URL ?>';</script>
<script src="<?= url('js/main.js') ?>"></script>
</body>
</html>