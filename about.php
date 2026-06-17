<?php
require_once 'config/db.php';
require_once 'includes/auth.php';
requireLogin();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>About Us — VASTRA™</title>
    <link rel="icon" type="image/svg+xml" href="/vastra/assets/favicon.svg">
    <link href="https://fonts.googleapis.com/css2?family=Playfair+Display:wght@400;500;600;700&family=DM+Sans:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="/vastra/css/style.css">
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }
        
        .page-banner {
            background: linear-gradient(135deg, #1a0a0e, #3E1F1F);
            padding: 48px 5%;
            text-align: center;
        }
        .page-banner h1 {
            font-family: 'Playfair Display', serif;
            font-size: 32px;
            font-weight: 500;
            color: #fff;
            margin-bottom: 8px;
        }
        .page-banner p {
            color: rgba(255,255,255,0.6);
            font-size: 14px;
        }
        
        .section {
            padding: 60px 5%;
            max-width: 1100px;
            margin: 0 auto;
        }
        .about-grid {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 48px;
            align-items: center;
        }
        .about-text h2 {
            font-family: 'Playfair Display', serif;
            font-size: 28px;
            color: #1A1A1A;
            margin-bottom: 16px;
        }
        .about-text p {
            color: #666;
            line-height: 1.7;
            font-size: 14px;
            margin-bottom: 16px;
        }
        
        .stats-grid {
            display: grid;
            grid-template-columns: repeat(2, 1fr);
            gap: 20px;
        }
        .stat-card {
            background: #FAFAFA;
            border: 1px solid #EAEAEA;
            border-radius: 16px;
            padding: 24px;
            text-align: center;
        }
        .stat-number {
            font-family: 'Playfair Display', serif;
            font-size: 32px;
            font-weight: 700;
            color: #6B1F2A;
        }
        .stat-label {
            font-size: 12px;
            color: #888;
            margin-top: 4px;
        }
        
        .mission-grid {
            display: grid;
            grid-template-columns: repeat(3, 1fr);
            gap: 30px;
            margin-top: 40px;
        }
        .mission-card {
            text-align: center;
            padding: 32px 20px;
            background: #fff;
            border: 1px solid #EAEAEA;
            border-radius: 20px;
        }
        .mission-icon {
            font-size: 40px;
            margin-bottom: 16px;
        }
        .mission-card h3 {
            font-size: 18px;
            font-weight: 600;
            margin-bottom: 10px;
        }
        .mission-card p {
            font-size: 13px;
            color: #666;
            line-height: 1.6;
        }
        
        .team-card {
            text-align: center;
            padding: 32px;
            background: #FAFAFA;
            border: 1px solid #EAEAEA;
            border-radius: 20px;
            max-width: 300px;
            margin: 0 auto;
        }
        .team-avatar {
            width: 80px;
            height: 80px;
            background: #6B1F2A;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            color: #fff;
            font-size: 32px;
            font-weight: 600;
            margin: 0 auto 16px;
        }
        .team-name {
            font-size: 18px;
            font-weight: 600;
            margin-bottom: 4px;
        }
        .team-role {
            font-size: 13px;
            color: #C9A84C;
            margin-bottom: 4px;
        }
        .team-college {
            font-size: 12px;
            color: #888;
        }
        
        @media (max-width: 768px) {
            .about-grid {
                grid-template-columns: 1fr;
                gap: 32px;
            }
            .mission-grid {
                grid-template-columns: 1fr;
                gap: 20px;
            }
            .stats-grid {
                grid-template-columns: repeat(2, 1fr);
            }
        }
    </style>
</head>
<body>

<?php include 'includes/navbar.php'; ?>

<div class="page-banner">
    <h1>About VASTRA™</h1>
    <p>Rent the Tradition — Our story</p>
</div>

<section class="section">
    <div class="about-grid">
        <div class="about-text">
            <h2>Why buy when you can rent?</h2>
            <p>VASTRA™ was born from a simple idea — why buy an expensive saree you'll wear once, when you can rent it for a fraction of the price?</p>
            <p>We believe every woman deserves to drape herself in premium silk without breaking the bank. Whether it's a wedding, festival, or family function — VASTRA™ has the perfect saree for you.</p>
            <p>Every saree in our collection is handpicked, carefully cleaned, and delivered to your doorstep — ready to wear.</p>
        </div>
        <div class="stats-grid">
            <div class="stat-card"><div class="stat-number">500+</div><div class="stat-label">Premium Sarees</div></div>
            <div class="stat-card"><div class="stat-number">1000+</div><div class="stat-label">Happy Customers</div></div>
            <div class="stat-card"><div class="stat-number">50+</div><div class="stat-label">Occasions</div></div>
            <div class="stat-card"><div class="stat-number">90%</div><div class="stat-label">Cost Savings</div></div>
        </div>
    </div>
</section>

<section class="section" style="background: #FAFAFA;">
    <div style="text-align: center;">
        <h2 style="font-family: 'Playfair Display', serif; font-size: 28px;">Our Mission</h2>
        <p style="color: #888; margin-top: 8px;">Making Indian tradition accessible to every woman</p>
    </div>
    <div class="mission-grid">
        <div class="mission-card"><div class="mission-icon">🌿</div><h3>Sustainable Fashion</h3><p>Renting reduces textile waste. Every rental is a step towards sustainable fashion.</p></div>
        <div class="mission-card"><div class="mission-icon">💰</div><h3>Affordable Luxury</h3><p>Wear ₹30,000 sarees for ₹999. Premium doesn't have to mean expensive.</p></div>
        <div class="mission-card"><div class="mission-icon">🤝</div><h3>Supporting Weavers</h3><p>We source directly from Indian weavers — supporting local artisans and traditions.</p></div>
    </div>
</section>

<section class="section">
    <div style="text-align: center;">
        <h2 style="font-family: 'Playfair Display', serif; font-size: 28px;">Built With ❤️</h2>
        <p style="color: #888; margin-top: 8px;">A passionate team from Puducherry</p>
    </div>
    <div class="team-card">
        <div class="team-avatar">P</div>
        <div class="team-name">Pavithra G</div>
        <div class="team-role">Full Stack Developer</div>
        <div class="team-college">WEC, Puducherry</div>
    </div>
</section>

<?php include 'includes/footer.php'; ?>
</body>
</html>