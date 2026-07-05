<?php
require_once 'config/db.php';
require_once 'config/app.php';
require_once 'includes/auth.php';

$stmt = $pdo->prepare("SELECT * FROM sarees WHERE available = 1 ORDER BY created_at DESC LIMIT 8");
$stmt->execute();
$featured = $stmt->fetchAll();

$naStmt = $pdo->prepare("SELECT * FROM sarees WHERE available = 1 ORDER BY id DESC LIMIT 10");
$naStmt->execute();
$newArrivals = $naStmt->fetchAll();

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

function getBadgeStyle($badge) {
    $badge = strtolower($badge);
    switch($badge) {
        case 'premium': return ['bg' => '#1A1A1A', 'color' => '#C9A84C'];
        case 'popular': return ['bg' => '#6B1F2A', 'color' => '#FFFFFF'];
        case 'new':     return ['bg' => '#C9A84C', 'color' => '#1A1A1A'];
        default:        return ['bg' => '#666666', 'color' => '#FFFFFF'];
    }
}

$heroSlides = [
    [
        'eyebrow'   => 'PREMIUM SAREE RENTAL',
        'line1'     => 'Rent the',
        'line2'     => 'Tradition',
        'desc'      => 'Handpicked sarees for every occasion. Delivered to your door.',
        'cta'       => url('browse.php'),
        'cta_label' => 'Browse Collection',
        'img'       => 'https://images.pexels.com/photos/36951401/pexels-photo-36951401.jpeg?auto=compress&cs=tinysrgb&w=1600',
    ],
    [
        'eyebrow'   => 'WEDDING SEASON SPECIAL',
        'line1'     => 'Bridal Elegance,',
        'line2'     => 'Without the Cost',
        'desc'      => 'Kanjivaram & Banarasi silks for your big day, starting at ₹999/day.',
        'cta'       => url('browse.php?occasion=Wedding'),
        'cta_label' => 'Shop Bridal',
        'img'       => 'https://images.pexels.com/photos/27575174/pexels-photo-27575174.jpeg?auto=compress&cs=tinysrgb&w=1600',
    ],
    [
        'eyebrow'   => 'FESTIVAL READY',
        'line1'     => 'Celebrate in',
        'line2'     => 'Style',
        'desc'      => 'Fresh festive arrivals, curated for Sangeet, Pooja & Reception.',
        'cta'       => url('browse.php?occasion=Festival'),
        'cta_label' => 'Explore Festive',
        'img'       => 'https://images.pexels.com/photos/28943474/pexels-photo-28943474.jpeg?auto=compress&cs=tinysrgb&w=1600',
    ],
];

$occasionPhotoMap = [
    'Wedding'   => 'photo-1610189844775-fab9c70b3406',
    'Festival'  => 'photo-1583391733956-6c78276477e2',
    'Party'     => 'photo-1583391733981-8498408b5e3b',
    'Reception' => 'photo-1610189025418-6c78276477e2',
    'Sangeet'   => 'photo-1606760227091-3dd870d97f81',
    'Casual'    => 'photo-1610189349520-689b8a6cb6cb',
];
$defaultPhotoId = 'photo-1610189349520-689b8a6cb6cb';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>VASTRA™ — Rent the Tradition</title>
    <meta name="description" content="Rent premium Kanjivaram, Banarasi & designer sarees for weddings, festivals & parties. Starting at ₹299/day, 100% refundable deposit, doorstep delivery.">
    <link rel="canonical" href="<?= SITE_URL ?>/index.php">
    <meta property="og:type" content="website">
    <meta property="og:title" content="VASTRA™ — Rent the Tradition">
    <meta property="og:description" content="Rent premium Kanjivaram, Banarasi & designer sarees for weddings, festivals & parties. Starting at ₹299/day, 100% refundable deposit.">
    <meta property="og:url" content="<?= SITE_URL ?>/index.php">
    <meta property="og:site_name" content="VASTRA">
    <meta name="twitter:card" content="summary_large_image">
    <meta name="twitter:title" content="VASTRA™ — Rent the Tradition">
    <meta name="twitter:description" content="Rent premium Kanjivaram, Banarasi & designer sarees for weddings, festivals & parties.">
    <script type="application/ld+json">
    <?= json_encode(['@context'=>'https://schema.org','@type'=>'Organization','name'=>'VASTRA','url'=>SITE_URL.'/index.php','sameAs'=>[]], JSON_UNESCAPED_SLASHES) ?>
    </script>
    <script type="application/ld+json">
    <?= json_encode(['@context'=>'https://schema.org','@type'=>'WebSite','name'=>'VASTRA','url'=>SITE_URL.'/index.php','potentialAction'=>['@type'=>'SearchAction','target'=>SITE_URL.'/browse.php?search={search_term_string}','query-input'=>'required name=search_term_string']], JSON_UNESCAPED_SLASHES) ?>
    </script>

    <link rel="icon" type="image/svg+xml" href="<?= asset("favicon.svg") ?>">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Playfair+Display:ital,wght@0,400;0,500;0,600;0,700;0,800;1,400;1,500;1,600;1,700&family=DM+Sans:opsz,wght@9..40,300;9..40,400;9..40,500;9..40,600&family=Cormorant+Garamond:ital,wght@0,400;0,500;1,400;1,500&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="<?= url("css/style.css") ?>">

<style>
/* ════════════════════════════════════════════════════════════
   VASTRA — HOMEPAGE  |  Premium Editorial System
   ════════════════════════════════════════════════════════════ */

*, *::before, *::after { margin:0; padding:0; box-sizing:border-box; }

/* ── GLOBAL MOBILE OVERFLOW GUARD ── */
html {
    overflow-x: hidden;
    max-width: 100%;
}

:root {
    --ink:      #1A1A1A;
    --maroon:   #6B1F2A;
    --maroon-d: #4A1520;
    --gold:     #C9A84C;
    --gold-l:   #E2C97E;
    --cream:    #FAF8F5;
    --linen:    #F5F0EA;
    --border:   #EDE5DB;
    --muted:    #8A7A6A;
    --serif:    'Playfair Display', Georgia, serif;
    --cormorant:'Cormorant Garamond', Georgia, serif;
    --sans:     'DM Sans', system-ui, sans-serif;
}

html { scroll-behavior: smooth; }

body {
    font-family: var(--sans);
    background: var(--cream);
    color: var(--ink);
    -webkit-font-smoothing: antialiased;
    overflow-x: hidden;
    margin: 0;
    padding: 0;
    width: 100%;
}

/* ── SECTION UTILITIES ── */
.v-section { padding: clamp(60px, 8vw, 100px) clamp(20px, 5%, 80px); }
.v-section--dark { background: var(--ink); }
.v-section--linen { background: var(--linen); }
.v-section--cream { background: var(--cream); }
.v-section--white { background: #fff; }

.v-eyebrow {
    display: inline-block;
    font-family: var(--sans);
    font-size: 9px;
    font-weight: 600;
    letter-spacing: 3.5px;
    text-transform: uppercase;
    color: var(--gold);
    margin-bottom: 18px;
}
.v-eyebrow--light { color: rgba(201,168,76,0.7); }

.v-heading {
    font-family: var(--serif);
    font-size: clamp(1.75rem, 3.5vw, 2.75rem);
    font-weight: 500;
    line-height: 1.12;
    color: var(--ink);
}
.v-heading--center { text-align: center; }
.v-heading--gold { color: var(--gold); }
.v-heading--white { color: #fff; }

.v-rule {
    width: 40px;
    height: 1px;
    background: var(--gold);
    margin: 16px 0 0;
}
.v-rule--center { margin: 16px auto 0; }

.v-sub {
    font-family: var(--cormorant);
    font-style: italic;
    font-size: clamp(1rem, 1.5vw, 1.2rem);
    color: var(--muted);
    margin-top: 10px;
}
.v-sub--center { text-align: center; }
.v-sub--light { color: rgba(255,255,255,0.35); }

/* ════════════════════════════════════════
   HERO — FULL WIDTH FIX
   ════════════════════════════════════════ */
.hero-stage {
    position: relative;
    height: clamp(560px, 88vh, 960px);
    background: #0D0808;
    overflow: hidden;
    margin: 0 !important;
    padding: 0 !important;
    width: 100% !important;
    max-width: 100% !important;
    left: 0 !important;
    right: 0 !important;
    border-radius: 0 !important;
}

.hero-saree-container {
    position: absolute;
    inset: 0;
    z-index: 1;
    margin: 0 !important;
    padding: 0 !important;
    width: 100% !important;
    max-width: 100% !important;
}

.hero-saree-base {
    position: absolute;
    inset: 0;
    background-size: cover;
    background-position: center 20%;
    background-repeat: no-repeat;
    transform-origin: center;
    animation: heroZoom 10s ease-out forwards;
    margin: 0 !important;
    padding: 0 !important;
    width: 100% !important;
}

.hero-saree-reveal {
    position: absolute;
    inset: 0;
    background-size: cover;
    background-position: center 20%;
    background-repeat: no-repeat;
    pointer-events: none;
    opacity: 0;
    clip-path: inset(0 100% 0 0);
    transition: clip-path 0.01s ease, opacity 0.01s ease;
    margin: 0 !important;
    padding: 0 !important;
    width: 100% !important;
}

.hero-saree-reveal.unfurling {
    animation: sareeUnfurl 3.2s cubic-bezier(0.65, 0, 0.35, 1) forwards;
}

@keyframes sareeUnfurl {
    0% { clip-path: inset(0 100% 0 0); opacity: 0; filter: blur(8px); }
    8% { opacity: 1; filter: blur(4px); }
    25% { clip-path: inset(0 65% 0 0); filter: blur(2px); }
    45% { clip-path: inset(0 45% 0 0); filter: blur(1px); }
    60% { clip-path: inset(0 25% 0 0); filter: blur(0.5px); }
    75% { clip-path: inset(0 12% 0 0); filter: blur(0); }
    85% { clip-path: inset(0 5% 0 0); }
    92% { clip-path: inset(0 1% 0 0); }
    100% { clip-path: inset(0 0% 0 0); opacity: 1; filter: blur(0); }
}

.hero-saree-reveal.mobile-drape {
    opacity: 0;
    animation: mobileSareeDrape 4s ease-in-out infinite;
}

@keyframes mobileSareeDrape {
    0%, 100% { opacity: 0.1; clip-path: inset(0 40% 0 0); filter: blur(4px); }
    25% { opacity: 0.3; clip-path: inset(0 20% 0 0); filter: blur(2px); }
    50% { opacity: 0.6; clip-path: inset(0 5% 0 0); filter: blur(1px); }
    75% { opacity: 0.4; clip-path: inset(0 15% 0 0); filter: blur(2px); }
}

@keyframes heroZoom {
    from { transform: scale(1.08); }
    to   { transform: scale(1.00); }
}

.hero-saree-vignette {
    position: absolute;
    inset: 0;
    z-index: 2;
    pointer-events: none;
    background:
        linear-gradient(95deg,
            rgba(10, 4, 4, 0.82) 0%,
            rgba(10, 4, 4, 0.50) 40%,
            rgba(10, 4, 4, 0.15) 65%,
            rgba(10, 4, 4, 0.02) 85%,
            rgba(10, 4, 4, 0.00) 100%),
        linear-gradient(0deg,
            rgba(10, 4, 4, 0.60) 0%,
            rgba(10, 4, 4, 0.00) 50%),
        linear-gradient(180deg,
            rgba(10, 4, 4, 0.15) 0%,
            transparent 30%);
    margin: 0 !important;
    padding: 0 !important;
    width: 100% !important;
}
/* On mobile portrait, shift vignette to cover full width evenly */
@media (max-width: 768px) {
    .hero-saree-vignette {
        background:
            linear-gradient(0deg,
                rgba(10, 4, 4, 0.75) 0%,
                rgba(10, 4, 4, 0.30) 50%,
                rgba(10, 4, 4, 0.10) 100%),
            linear-gradient(180deg,
                rgba(10, 4, 4, 0.20) 0%,
                transparent 30%);
    }
}

.hero-saree-border {
    position: absolute;
    bottom: 0;
    left: 0;
    right: 0;
    height: 4px;
    z-index: 2;
    background: linear-gradient(to right, 
        transparent 0%,
        var(--gold) 15%,
        var(--gold-l) 30%,
        var(--gold) 50%,
        var(--gold-l) 70%,
        var(--gold) 85%,
        transparent 100%
    );
    opacity: 0.6;
    transform: scaleX(0);
    transform-origin: left;
    animation: borderReveal 2s ease-out 0.5s forwards;
}

@keyframes borderReveal {
    from { transform: scaleX(0); opacity: 0; }
    to { transform: scaleX(1); opacity: 0.6; }
}

.hero-particles {
    position: absolute;
    inset: 0;
    z-index: 2;
    pointer-events: none;
    overflow: hidden;
    margin: 0 !important;
    padding: 0 !important;
    width: 100% !important;
}

.particle {
    position: absolute;
    width: 3px;
    height: 3px;
    background: var(--gold);
    border-radius: 50%;
    opacity: 0;
    animation: particleFloat 8s ease-in-out infinite;
}

.particle:nth-child(1) { left: 10%; top: 20%; animation-delay: 0s; }
.particle:nth-child(2) { left: 25%; top: 60%; animation-delay: 1.2s; width: 4px; height: 4px; }
.particle:nth-child(3) { left: 50%; top: 15%; animation-delay: 2.5s; }
.particle:nth-child(4) { left: 70%; top: 70%; animation-delay: 3.8s; width: 5px; height: 5px; }
.particle:nth-child(5) { left: 85%; top: 30%; animation-delay: 5s; }
.particle:nth-child(6) { left: 40%; top: 85%; animation-delay: 6.2s; width: 4px; height: 4px; }
.particle:nth-child(7) { left: 15%; top: 45%; animation-delay: 0.8s; }
.particle:nth-child(8) { left: 60%; top: 45%; animation-delay: 3s; }

@keyframes particleFloat {
    0%, 100% { opacity: 0; transform: translateY(0) scale(0); }
    20% { opacity: 0.8; transform: translateY(-20px) scale(1); }
    80% { opacity: 0.4; transform: translateY(-60px) scale(0.8); }
}

.hero-saree-content {
    position: absolute;
    inset: 0;
    display: flex;
    flex-direction: column;
    justify-content: flex-end;
    padding: 0 clamp(24px, 7%, 120px) clamp(60px, 8vh, 100px);
    width: 100% !important;
    max-width: 100% !important;
    z-index: 3;
    pointer-events: none;
    margin: 0 !important;
    left: 0 !important;
    right: 0 !important;
}

.hero-saree-content .hero-pill,
.hero-saree-content .hero-h1,
.hero-saree-content .hero-desc,
.hero-saree-content .hero-cta-row {
    pointer-events: auto;
}

.hero-saree-content > * {
    opacity: 0;
    transform: translateY(30px) scale(0.98);
    transition: opacity 0.9s cubic-bezier(0.16, 1, 0.3, 1),
                transform 0.9s cubic-bezier(0.16, 1, 0.3, 1);
}

.hero-saree-content .hero-pill { transition-delay: 0.4s; }
.hero-saree-content .hero-h1 { transition-delay: 0.7s; }
.hero-saree-content .hero-h1 em { transition-delay: 0.9s; }
.hero-saree-content .hero-desc { transition-delay: 1.1s; }
.hero-saree-content .hero-cta-row { transition-delay: 1.3s; }

.hero-saree-content.loaded > * {
    opacity: 1;
    transform: translateY(0) scale(1);
}

/* ── HERO BUTTONS ── */
.hero-btn-primary {
    display: inline-flex;
    align-items: center;
    gap: 12px;
    background: var(--gold);
    color: var(--ink);
    font-family: var(--sans);
    font-size: 10px;
    font-weight: 600;
    letter-spacing: 2px;
    text-transform: uppercase;
    text-decoration: none;
    padding: 14px 30px;
    border-radius: 1px;
    transition: background 0.25s ease, transform 0.25s ease, box-shadow 0.25s ease;
    white-space: nowrap;
    position: relative;
    overflow: hidden;
}
.hero-btn-primary::after {
    content: '';
    position: absolute;
    inset: 0;
    background: linear-gradient(135deg, rgba(255,255,255,0.2) 0%, transparent 50%);
    opacity: 0;
    transition: opacity 0.3s;
}
.hero-btn-primary:hover {
    background: var(--gold-l);
    transform: translateY(-2px);
    box-shadow: 0 8px 32px rgba(201,168,76,0.25);
}
.hero-btn-primary:hover::after { opacity: 1; }
.hero-btn-primary svg { flex-shrink: 0; transition: transform 0.25s; }
.hero-btn-primary:hover svg { transform: translateX(4px); }

.hero-btn-ghost {
    display: inline-flex;
    align-items: center;
    gap: 8px;
    font-family: var(--sans);
    font-size: 10px;
    font-weight: 500;
    letter-spacing: 2px;
    text-transform: uppercase;
    color: rgba(255,255,255,0.55);
    text-decoration: none;
    border-bottom: 1px solid rgba(255,255,255,0.2);
    padding-bottom: 2px;
    transition: color 0.2s, border-color 0.2s, gap 0.2s;
    white-space: nowrap;
}
.hero-btn-ghost:hover { 
    color: var(--gold-l); 
    border-color: var(--gold);
    gap: 12px;
}
.hero-btn-ghost svg { transition: transform 0.25s; }
.hero-btn-ghost:hover svg { transform: translateX(3px); }

.hero-pill {
    display: inline-flex;
    align-items: center;
    gap: 10px;
    margin-bottom: 22px;
    width: fit-content;
}
.hero-pill-dot {
    width: 5px;
    height: 5px;
    border-radius: 50%;
    background: var(--gold);
    flex-shrink: 0;
    box-shadow: 0 0 12px rgba(201,168,76,0.3);
    animation: dotGlow 2s ease-in-out infinite;
}

@keyframes dotGlow {
    0%, 100% { transform: scale(1); box-shadow: 0 0 12px rgba(201,168,76,0.3); }
    50% { transform: scale(1.6); box-shadow: 0 0 24px rgba(201,168,76,0.6); }
}

.hero-pill-text {
    font-family: var(--sans);
    font-size: 9px;
    font-weight: 500;
    letter-spacing: 3.5px;
    text-transform: uppercase;
    color: rgba(201,168,76,0.8);
}

.hero-h1 {
    font-family: var(--serif);
    font-size: clamp(3rem, 7vw, 6rem);
    font-weight: 500;
    line-height: 0.92;
    color: #fff;
    margin-bottom: 22px;
    letter-spacing: -0.01em;
}
.hero-h1 em {
    display: block;
    font-style: italic;
    font-weight: 400;
    color: var(--gold-l);
    font-size: 1.08em;
    text-shadow: 0 2px 40px rgba(201,168,76,0.12);
    position: relative;
}
.hero-h1 em::after {
    content: '';
    position: absolute;
    bottom: -6px;
    left: 0;
    width: 60px;
    height: 2px;
    background: linear-gradient(to right, var(--gold), transparent);
    opacity: 0;
    animation: underlineReveal 1.2s ease-out 1.5s forwards;
}

@keyframes underlineReveal {
    from { opacity: 0; width: 0; }
    to { opacity: 0.6; width: 60px; }
}

.hero-desc {
    font-family: var(--cormorant);
    font-size: clamp(1.05rem, 1.8vw, 1.35rem);
    font-weight: 400;
    color: rgba(255,255,255,0.55);
    line-height: 1.6;
    margin-bottom: 36px;
    max-width: 560px;
}

.hero-cta-row {
    display: flex;
    align-items: center;
    gap: 24px;
    flex-wrap: wrap;
    margin-bottom: 48px;
}

/* ── MOBILE FIXES ── */
@media (max-width: 768px) {
    .hero-stage {
        height: clamp(480px, 85vh, 720px) !important;
        margin: 0 !important;
        padding: 0 !important;
        width: 100% !important;
        border-radius: 0 !important;
    }

    /* Push hero content above bottom nav bar (64px) */
    .hero-saree-content {
        padding: 0 16px clamp(110px, 16vh, 140px) !important;
        width: 100% !important;
        max-width: 100% !important;
        left: 0 !important;
        right: 0 !important;
    }

    .hero-h1 {
        font-size: clamp(2.4rem, 9vw, 3.8rem) !important;
    }

    /* Hero desc shorter on mobile */
    .hero-desc {
        font-size: 1rem !important;
        margin-bottom: 24px !important;
    }

    /* CTA row stacks on mobile */
    .hero-cta-row {
        flex-direction: column !important;
        align-items: flex-start !important;
        gap: 14px !important;
        margin-bottom: 0 !important;
    }
}

@media (max-width: 540px) {
    .hero-saree-content {
        padding: 0 16px clamp(100px, 14vh, 120px) !important;
    }

    .hero-h1 {
        font-size: clamp(2rem, 11vw, 3rem) !important;
        line-height: 1.0 !important;
    }

    .hero-pill { margin-bottom: 14px !important; }
}

@media (max-width: 380px) {
    .hero-saree-content {
        padding: 0 12px clamp(90px, 12vh, 110px) !important;
    }
}

/* ── ATELIER RIBBON ── */
.atelier-ribbon {
    background: var(--ink);
    padding: clamp(28px, 4vw, 48px) clamp(20px, 5%, 80px);
    display: flex;
    flex-direction: column;
    align-items: center;
    gap: 14px;
    border-bottom: 1px solid rgba(201,168,76,0.08);
    position: relative;
    overflow: hidden;
}
.atelier-ribbon::before {
    content: '';
    position: absolute;
    inset: 0;
    background: radial-gradient(ellipse 60% 140% at 50% 120%, rgba(201,168,76,0.06) 0%, transparent 70%);
    pointer-events: none;
}
.atelier-headline {
    font-family: var(--cormorant);
    font-size: clamp(1.2rem, 2.5vw, 1.9rem);
    font-style: italic;
    font-weight: 400;
    color: rgba(255,255,255,0.85);
    text-align: center;
    letter-spacing: 0.01em;
    line-height: 1.3;
    position: relative;
    z-index: 1;
}
.atelier-headline em {
    color: var(--gold);
    font-style: normal;
    font-weight: 500;
}
.atelier-rule {
    display: flex;
    align-items: center;
    gap: 16px;
    position: relative;
    z-index: 1;
}
.atelier-rule span {
    font-size: 8px;
    letter-spacing: 3px;
    text-transform: uppercase;
    color: rgba(201,168,76,0.4);
    font-family: var(--sans);
    white-space: nowrap;
}
.atelier-rule::before,
.atelier-rule::after {
    content: '';
    width: clamp(40px, 6vw, 90px);
    height: 1px;
    background: linear-gradient(to right, transparent, rgba(201,168,76,0.3), transparent);
}

/* ── MARQUEE ── */
.v-marquee {
    background: #3E1F1F;
    padding: 15px 0;
    overflow: hidden;
    border-top: 1px solid rgba(201,168,76,0.10);
    border-bottom: 1px solid rgba(201,168,76,0.10);
}
.v-marquee-track-wrap {
    overflow: hidden;
    white-space: nowrap;
}
.v-marquee-track {
    display: inline-flex;
    align-items: center;
    gap: 20px;
    font-family: var(--cormorant);
    font-size: clamp(1rem, 2vw, 1.45rem);
    font-style: italic;
    font-weight: 400;
    color: var(--gold);
    animation: vastraMarquee 28s linear infinite;
    width: max-content;
}
.v-marquee-track .dot {
    color: rgba(201,168,76,0.25);
    font-size: 0.7em;
    font-style: normal;
}
.v-marquee-track-wrap:hover .v-marquee-track {
    animation-play-state: paused;
}
@keyframes vastraMarquee {
    from { transform: translateX(0); }
    to   { transform: translateX(-50%); }
}

/* ── STATS STRIP ── */
.v-stats {
    background: #fff;
    border-bottom: 1px solid var(--border);
    display: flex;
    justify-content: center;
    flex-wrap: wrap;
}
.v-stat {
    display: flex;
    flex-direction: column;
    align-items: center;
    padding: 22px clamp(20px, 4vw, 56px);
    position: relative;
}
.v-stat + .v-stat::before {
    content: '';
    position: absolute;
    left: 0;
    top: 50%;
    transform: translateY(-50%);
    height: 28px;
    width: 1px;
    background: var(--border);
}
.v-stat-num {
    font-family: var(--serif);
    font-size: clamp(1.3rem, 2.5vw, 1.8rem);
    font-weight: 600;
    color: var(--maroon);
    line-height: 1;
}
.v-stat-lbl {
    font-size: 9px;
    color: var(--muted);
    letter-spacing: 1.5px;
    text-transform: uppercase;
    margin-top: 5px;
}

/* ── OCCASION GRID ── */
.v-occasion-grid {
    display: grid;
    grid-template-columns: repeat(7, 1fr);
    gap: clamp(10px, 1.5vw, 18px);
    margin-top: clamp(32px, 4vw, 48px);
}
.v-occ-card {
    display: block;
    text-decoration: none;
    position: relative;
    aspect-ratio: 2/3;
    overflow: hidden;
    background: var(--linen);
}
.v-occ-card img {
    position: absolute;
    inset: 0;
    width: 100%;
    height: 100%;
    object-fit: cover;
    transition: transform 0.6s cubic-bezier(0.22,1,0.36,1);
}
.v-occ-card:hover img { transform: scale(1.07); }
.v-occ-overlay {
    position: absolute;
    inset: 0;
    background: linear-gradient(to top, rgba(10,4,4,0.72) 0%, rgba(10,4,4,0) 55%);
    transition: background 0.3s;
}
.v-occ-card:hover .v-occ-overlay {
    background: linear-gradient(to top, rgba(10,4,4,0.85) 0%, rgba(10,4,4,0.1) 65%);
}
.v-occ-label {
    position: absolute;
    bottom: 0;
    left: 0;
    right: 0;
    padding: 14px 10px 12px;
    text-align: center;
}
.v-occ-label-text {
    font-family: var(--sans);
    font-size: 9px;
    font-weight: 600;
    letter-spacing: 2px;
    text-transform: uppercase;
    color: rgba(255,255,255,0.85);
    display: block;
}
.v-occ-card:hover .v-occ-label-text { color: var(--gold-l); }

/* ── PRODUCT GRID ── */
.v-grid {
    display: grid;
    grid-template-columns: repeat(auto-fill, minmax(min(260px, 100%), 1fr));
    gap: clamp(16px, 2.5vw, 28px);
    align-items: stretch;
}

.v-card {
    background: #fff;
    position: relative;
    transition: transform 0.35s ease, box-shadow 0.35s ease;
    display: flex;
    flex-direction: column;
    height: 100%;
}
.v-card:hover {
    transform: translateY(-5px);
    box-shadow: 0 16px 48px rgba(0,0,0,0.07);
}
.v-card-img {
    aspect-ratio: 3/4;
    overflow: hidden;
    background: var(--linen);
    position: relative;
    width: 100%;
    flex-shrink: 0;
}
.v-card-img img {
    width: 100%;
    height: 100%;
    object-fit: cover;
    object-position: top center;
    display: block;
    position: absolute;
    top: 0;
    left: 0;
    transition: transform 0.7s ease;
}
.v-card:hover .v-card-img img { transform: scale(1.05); }

.v-card-badge {
    position: absolute;
    top: 12px;
    left: 12px;
    padding: 3px 10px;
    font-size: 8px;
    font-weight: 700;
    letter-spacing: 1px;
    text-transform: uppercase;
    z-index: 2;
}
.v-card-wish {
    position: absolute;
    top: 10px;
    right: 10px;
    width: 36px;
    height: 36px;
    background: rgba(255,255,255,0.0);
    border: none;
    cursor: pointer;
    display: flex;
    align-items: center;
    justify-content: center;
    z-index: 5;
    transition: background 0.25s ease, transform 0.2s ease;
    border-radius: 50%;
    padding: 0;
}
.v-card-wish svg {
    width: 21px;
    height: 21px;
    stroke: #fff;
    stroke-width: 1.4;
    fill: none;
    transition: fill 0.25s ease, stroke 0.25s ease, transform 0.2s ease;
    filter: drop-shadow(0 1px 2px rgba(0,0,0,0.35));
}
.v-card-wish:hover { background: rgba(255,255,255,0.14); transform: scale(1.06); }
.v-card-wish:active svg { transform: scale(0.88); }
.v-card-wish.wishlisted svg {
    fill: #C53030;
    stroke: #C53030;
    filter: drop-shadow(0 1px 3px rgba(197,48,48,0.35));
}
.v-card-overlay {
    position: absolute;
    inset: 0;
    background: rgba(0,0,0,0);
    display: flex;
    align-items: center;
    justify-content: center;
    opacity: 0;
    transition: all 0.3s;
    z-index: 4;
}
.v-card:hover .v-card-overlay {
    opacity: 1;
    background: rgba(0,0,0,0.28);
}
.v-card-qv {
    padding: 10px 24px;
    background: #fff;
    color: var(--maroon);
    border: none;
    font-family: var(--sans);
    font-size: 9px;
    font-weight: 700;
    letter-spacing: 2px;
    text-transform: uppercase;
    cursor: pointer;
    text-decoration: none;
    transform: translateY(8px);
    transition: transform 0.3s ease, background 0.2s;
}
.v-card:hover .v-card-qv { transform: translateY(0); }
.v-card-qv:hover { background: var(--linen); }

.v-card-body {
    padding: 14px 0 6px;
    flex: 1;
    display: flex;
    flex-direction: column;
}
.v-card-name {
    font-family: var(--serif);
    font-size: 1rem;
    font-weight: 500;
    color: var(--ink);
    margin-bottom: 4px;
    line-height: 1.2;
    display: -webkit-box;
    -webkit-line-clamp: 2;
    -webkit-box-orient: vertical;
    overflow: hidden;
}
.v-card-meta {
    font-size: 10px;
    color: var(--muted);
    letter-spacing: 0.3px;
    margin-bottom: 12px;
}
.v-card-price-row {
    display: flex;
    align-items: baseline;
    gap: 8px;
    margin-bottom: 14px;
    flex-wrap: wrap;
    margin-top: auto;
}
.v-card-price-main { font-size: 1.1rem; font-weight: 700; color: var(--maroon); }
.v-card-price-unit { font-size: 10px; color: var(--muted); }
.v-card-deposit {
    font-size: 9px;
    color: var(--muted);
    background: var(--linen);
    padding: 2px 9px;
    margin-left: auto;
    font-weight: 600;
}
.v-card-cta {
    display: block;
    width: 100%;
    text-align: center;
    padding: 11px;
    background: var(--maroon);
    color: #fff;
    font-family: var(--sans);
    font-weight: 500;
    font-size: 10px;
    letter-spacing: 1.5px;
    text-transform: uppercase;
    transition: background 0.2s;
    border: none;
    cursor: pointer;
    text-decoration: none;
    margin-top: auto;
    flex-shrink: 0;
}
.v-card-cta:hover { background: var(--maroon-d); }

/* ── NEW ARRIVALS ── */
.v-na-head {
    display: flex;
    align-items: flex-end;
    justify-content: space-between;
    gap: 24px;
    margin-bottom: clamp(36px, 5vw, 56px);
}
.v-na-head-text { max-width: 560px; }
.v-na-head .v-sub { margin-top: 12px; }
.v-na-cta-top {
    display: inline-flex;
    align-items: center;
    gap: 8px;
    font-family: var(--sans);
    font-size: 10px;
    font-weight: 600;
    letter-spacing: 2px;
    text-transform: uppercase;
    color: var(--maroon);
    text-decoration: none;
    border-bottom: 1px solid transparent;
    padding-bottom: 3px;
    transition: border-color 0.25s ease, color 0.25s ease, gap 0.25s ease;
    white-space: nowrap;
    flex-shrink: 0;
}
@media (max-width: 768px) {
    .v-na-cta-top { align-self: flex-start; }
}
.v-na-cta-top svg { transition: transform 0.25s ease; }
.v-na-cta-top:hover { color: var(--maroon-d); border-color: var(--gold); gap: 12px; }
.v-na-cta-top:hover svg { transform: translateX(3px); }

.v-na-composition {
    display: grid;
    grid-template-columns: 1.3fr 1fr;
    gap: clamp(20px, 2.5vw, 32px);
    align-items: stretch;
}

.v-na-feature {
    position: relative;
    text-decoration: none;
    display: block;
    overflow: hidden;
    background: var(--linen);
    aspect-ratio: 4/5;
}
.v-na-feature img {
    width: 100%;
    height: 100%;
    object-fit: cover;
    object-position: top center;
    display: block;
    transition: transform 0.9s cubic-bezier(0.22,1,0.36,1);
}
.v-na-feature:hover img { transform: scale(1.045); }
.v-na-feature-scrim {
    position: absolute;
    inset: 0;
    background: linear-gradient(to top, rgba(10,4,4,0.78) 0%, rgba(10,4,4,0.18) 42%, rgba(10,4,4,0) 65%);
}
.v-na-feature-tag {
    position: absolute;
    top: 20px;
    left: 20px;
    font-family: var(--sans);
    font-size: 9px;
    font-weight: 700;
    letter-spacing: 2px;
    text-transform: uppercase;
    padding: 5px 13px;
    background: var(--gold);
    color: var(--ink);
}
.v-na-feature-info {
    position: absolute;
    left: 0; right: 0; bottom: 0;
    padding: clamp(16px, 3vw, 32px);
    color: #fff;
}
@media (max-width: 768px) {
    .v-na-feature-info  { padding: 14px 16px; }
    .v-na-feature-name  { font-size: 1.1rem !important; margin-bottom: 4px; }
    .v-na-feature-meta  { font-size: 0.85rem; margin-bottom: 10px; }
    .v-na-feature-deposit { display: none; }
}
.v-na-feature-eyebrow {
    font-family: var(--sans);
    font-size: 9px;
    font-weight: 600;
    letter-spacing: 2.5px;
    text-transform: uppercase;
    color: rgba(201,168,76,0.85);
    display: block;
    margin-bottom: 10px;
}
.v-na-feature-name {
    font-family: var(--serif);
    font-size: clamp(1.4rem, 2.6vw, 1.9rem);
    font-weight: 500;
    line-height: 1.15;
    margin-bottom: 8px;
}
.v-na-feature-meta {
    font-family: var(--cormorant);
    font-style: italic;
    font-size: 0.95rem;
    color: rgba(255,255,255,0.6);
    margin-bottom: 16px;
}
.v-na-feature-price-row {
    display: flex;
    align-items: baseline;
    gap: 10px;
}
.v-na-feature-price { font-size: 1.2rem; font-weight: 700; color: #fff; }
.v-na-feature-price span { font-size: 10px; font-weight: 400; color: rgba(255,255,255,0.5); margin-left: 3px; }
.v-na-feature-deposit {
    font-size: 9px;
    color: rgba(255,255,255,0.5);
    border-left: 1px solid rgba(255,255,255,0.2);
    padding-left: 10px;
}

.v-na-stack {
    display: flex;
    flex-direction: column;
    gap: clamp(20px, 2.5vw, 32px);
}
.v-na-secondary {
    position: relative;
    text-decoration: none;
    display: block;
    overflow: hidden;
    background: var(--linen);
    flex: 1;
    min-height: 0;
}
.v-na-secondary img {
    width: 100%;
    height: 100%;
    object-fit: cover;
    object-position: top center;
    display: block;
    position: absolute;
    inset: 0;
    transition: transform 0.8s cubic-bezier(0.22,1,0.36,1);
}
.v-na-secondary:hover img { transform: scale(1.05); }
.v-na-secondary-scrim {
    position: absolute;
    inset: 0;
    background: linear-gradient(to top, rgba(10,4,4,0.72) 0%, rgba(10,4,4,0.05) 60%);
}
.v-na-secondary-tag {
    position: absolute;
    top: 14px;
    left: 14px;
    font-family: var(--sans);
    font-size: 8px;
    font-weight: 700;
    letter-spacing: 1.5px;
    text-transform: uppercase;
    padding: 4px 10px;
    z-index: 2;
}
.v-na-secondary-info {
    position: absolute;
    left: 0; right: 0; bottom: 0;
    padding: 16px 18px;
    color: #fff;
    z-index: 1;
}
.v-na-secondary-name {
    font-family: var(--serif);
    font-size: 1rem;
    font-weight: 500;
    margin-bottom: 4px;
    line-height: 1.25;
}
.v-na-secondary-price {
    font-size: 0.85rem;
    font-weight: 700;
}
.v-na-secondary-price span {
    font-size: 9px;
    font-weight: 400;
    color: rgba(255,255,255,0.55);
    margin-left: 2px;
}

.v-na-row {
    display: grid;
    grid-template-columns: repeat(4, 1fr);
    gap: clamp(14px, 1.8vw, 20px);
    margin-top: clamp(20px, 2.5vw, 32px);
    align-items: stretch;
}

.v-na-mini {
    text-decoration: none;
    color: inherit;
    display: flex;
    flex-direction: column;
    height: 100%;
    max-width: 100%;
}
.v-na-mini-img {
    aspect-ratio: 4/5;
    overflow: hidden;
    background: var(--linen);
    position: relative;
    margin-bottom: 10px;
    flex-shrink: 0;
}
.v-na-mini-img img {
    width: 100%;
    height: 100%;
    object-fit: cover;
    object-position: top center;
    display: block;
    position: absolute;
    inset: 0;
    transition: transform 0.6s cubic-bezier(0.22,1,0.36,1);
}
.v-na-mini:hover .v-na-mini-img img { transform: scale(1.045); }
.v-na-mini-tag {
    position: absolute;
    top: 10px;
    left: 10px;
    font-size: 8px;
    font-weight: 700;
    letter-spacing: 1.5px;
    text-transform: uppercase;
    padding: 3px 9px;
    z-index: 2;
}
.v-na-mini-name {
    font-family: var(--serif);
    font-size: 0.88rem;
    font-weight: 500;
    color: var(--ink);
    margin-bottom: 3px;
    min-height: 2rem;
    line-height: 1.2;
    display: -webkit-box;
    -webkit-line-clamp: 2;
    -webkit-box-orient: vertical;
    overflow: hidden;
}
.v-na-mini-price {
    font-size: 0.85rem;
    font-weight: 700;
    color: var(--maroon);
    margin-top: auto;
}
.v-na-mini-price span {
    font-size: 9px;
    font-weight: 400;
    color: var(--muted);
    margin-left: 3px;
}

/* ── HOW IT WORKS ── */
.v-steps {
    display: grid;
    grid-template-columns: repeat(4, 1fr);
    gap: clamp(20px, 3vw, 40px);
    margin-top: clamp(36px, 5vw, 56px);
    position: relative;
}
.v-steps::before {
    content: '';
    position: absolute;
    top: 35px;
    left: calc(12.5% + 35px);
    right: calc(12.5% + 35px);
    height: 1px;
    background: linear-gradient(to right, var(--border) 0%, var(--gold) 50%, var(--border) 100%);
    opacity: 0.5;
}
.v-step {
    text-align: center;
    padding: 0 clamp(8px, 2vw, 20px);
    position: relative;
    z-index: 1;
}
.v-step-circle {
    width: 70px;
    height: 70px;
    border-radius: 50%;
    background: #fff;
    border: 1px solid var(--border);
    display: flex;
    align-items: center;
    justify-content: center;
    margin: 0 auto 18px;
    font-size: 1.6rem;
    position: relative;
    transition: border-color 0.3s, box-shadow 0.3s;
}
.v-step:hover .v-step-circle {
    border-color: var(--gold);
    box-shadow: 0 0 0 6px rgba(201,168,76,0.07);
}
.v-step-num {
    font-size: 8px;
    color: var(--gold);
    font-weight: 700;
    letter-spacing: 2px;
    text-transform: uppercase;
    margin-bottom: 8px;
    font-family: var(--sans);
}
.v-step-title {
    font-family: var(--serif);
    font-size: 1rem;
    font-weight: 500;
    margin-bottom: 6px;
    color: var(--ink);
}
.v-step-desc { font-size: 11px; color: var(--muted); line-height: 1.6; }

/* ── WHY VASTRA ── */
.v-why-grid {
    display: grid;
    grid-template-columns: repeat(4, 1fr);
    gap: clamp(16px, 2vw, 24px);
    margin-top: clamp(36px, 5vw, 56px);
}
.v-why-card {
    border: 1px solid rgba(255,255,255,0.05);
    padding: clamp(20px, 3vw, 32px) clamp(16px, 2.5vw, 24px);
    text-align: center;
    transition: border-color 0.3s, background 0.3s;
}
.v-why-card:hover {
    border-color: rgba(201,168,76,0.2);
    background: rgba(201,168,76,0.03);
}
.v-why-icon { font-size: 1.8rem; margin-bottom: 14px; display: block; }
.v-why-title {
    font-family: var(--serif);
    font-size: 0.9rem;
    color: var(--gold);
    font-weight: 500;
    margin-bottom: 8px;
}
.v-why-desc { font-size: 11px; color: rgba(255,255,255,0.35); line-height: 1.6; }

/* ── TESTIMONIALS ── */
.v-test-grid {
    display: grid;
    grid-template-columns: repeat(3, 1fr);
    gap: clamp(16px, 2.5vw, 28px);
    margin-top: clamp(32px, 4vw, 48px);
}
.v-test-card {
    background: var(--cream);
    padding: clamp(20px, 3vw, 28px);
    border: 1px solid var(--border);
    position: relative;
}
.v-test-card::before {
    content: '\201C';
    font-family: var(--cormorant);
    font-size: 5rem;
    line-height: 0.7;
    color: rgba(201,168,76,0.15);
    position: absolute;
    top: 20px;
    left: 20px;
    pointer-events: none;
}
.v-test-text {
    font-family: var(--cormorant);
    font-style: italic;
    font-size: clamp(1rem, 1.5vw, 1.15rem);
    color: #5A4A40;
    line-height: 1.7;
    margin-bottom: 20px;
    position: relative;
    z-index: 1;
}
.v-test-author { display: flex; align-items: center; gap: 12px; }
.v-test-avatar {
    width: 38px;
    height: 38px;
    border-radius: 50%;
    background: var(--maroon);
    color: #fff;
    display: flex;
    align-items: center;
    justify-content: center;
    font-weight: 600;
    font-size: 14px;
    flex-shrink: 0;
}
.v-test-name { font-weight: 600; font-size: 13px; color: var(--ink); }
.v-test-loc  { font-size: 10px; color: var(--muted); margin-top: 2px; }

/* ── SCROLL REVEAL ── */
.sr {
    opacity: 0;
    transform: translateY(28px);
    transition: opacity 0.7s ease, transform 0.7s ease;
}
.sr.visible {
    opacity: 1;
    transform: none;
}
.sr-delay-1 { transition-delay: 0.1s; }
.sr-delay-2 { transition-delay: 0.2s; }
.sr-delay-3 { transition-delay: 0.3s; }
.sr-delay-4 { transition-delay: 0.4s; }

/* ── BACK TO TOP ── */
#vBackTop {
    position: fixed;
    bottom: 32px;
    right: 32px;
    width: 44px;
    height: 44px;
    background: var(--maroon);
    color: var(--gold);
    border: none;
    cursor: pointer;
    z-index: 999;
    opacity: 0;
    visibility: hidden;
    transition: all 0.3s ease;
    display: flex;
    align-items: center;
    justify-content: center;
    border-radius: 1px;
    box-shadow: 0 4px 20px rgba(107,31,42,0.25);
}
#vBackTop.visible { opacity: 1; visibility: visible; }
#vBackTop:hover { background: var(--maroon-d); transform: translateY(-3px); }

/* ── CTA BUTTON ── */
.v-cta-gold {
    display: inline-flex;
    align-items: center;
    gap: 10px;
    background: var(--gold);
    color: var(--ink);
    font-family: var(--sans);
    font-size: 10px;
    font-weight: 600;
    letter-spacing: 2px;
    text-transform: uppercase;
    text-decoration: none;
    padding: 13px 28px;
    border-radius: 1px;
    transition: background 0.2s, transform 0.2s;
}
.v-cta-gold:hover { background: var(--gold-l); transform: translateY(-2px); }

/* ── RESPONSIVE ── */
@media (max-width: 1100px) {
    .v-occasion-grid { grid-template-columns: repeat(4, 1fr); }
    .v-why-grid      { grid-template-columns: repeat(2, 1fr); }
    .v-steps         { grid-template-columns: repeat(2, 1fr); }
    .v-steps::before { display: none; }
    .v-test-grid     { grid-template-columns: repeat(2, 1fr); }
    .v-na-row        { grid-template-columns: repeat(3, 1fr); }
}
@media (max-width: 900px) {
    .v-na-composition { grid-template-columns: 1fr; }
    .v-na-feature     { aspect-ratio: 16/10; }
    .v-na-stack       { flex-direction: row; }
    .v-na-secondary   { aspect-ratio: 1/1; }
}
@media (max-width: 768px) {
    .v-occasion-grid { grid-template-columns: repeat(3, 1fr); }
    .v-grid          { grid-template-columns: repeat(2, 1fr); gap: 12px; }
    .v-steps         { grid-template-columns: repeat(2, 1fr); }
    .v-test-grid     { grid-template-columns: 1fr; }
    .v-stat + .v-stat::before { display: none; }
    .v-na-head       { flex-direction: column; align-items: flex-start; gap: 16px; }
    .v-na-row        { grid-template-columns: repeat(2, 1fr); }
    .hero-saree-border { display: none; }
    .v-section       { padding: clamp(40px, 6vw, 60px) clamp(16px, 4%, 32px); }
    .v-na-feature    { aspect-ratio: 4/3; }
    .v-na-stack      { flex-direction: row; gap: 12px; }
    .v-na-secondary  { aspect-ratio: 3/4; min-height: 180px; }
    #vBackTop        { bottom: 80px; right: 16px; }
}
@media (max-width: 600px) {
    .v-na-stack      { flex-direction: row; gap: 10px; }
    .v-na-secondary  { aspect-ratio: 1/1; }
    .v-na-feature    { aspect-ratio: 3/2; }
}
@media (max-width: 540px) {
    .v-occasion-grid { grid-template-columns: repeat(2, 1fr); }
    .v-grid          { grid-template-columns: 1fr; gap: 16px; }
    .v-steps         { grid-template-columns: 1fr; }
    .v-why-grid      { grid-template-columns: 1fr; }
    .v-na-stack      { flex-direction: column; }
    .v-na-secondary  { aspect-ratio: 4/3; min-height: 160px; }
    .v-na-feature    { aspect-ratio: 3/2; }
    .v-na-row        { grid-template-columns: repeat(2, 1fr); gap: 12px; }
    .v-na-mini-name  { min-height: 1.8rem; font-size: 0.82rem; }
    .v-stats         { flex-wrap: wrap; }
    .v-stat          { flex: 0 0 50%; padding: 18px 12px; }
}
@media (max-width: 380px) {
    .v-occasion-grid { grid-template-columns: repeat(2, 1fr); gap: 8px; }
    .v-na-row        { grid-template-columns: 1fr 1fr; gap: 10px; }
    .v-section       { padding: 36px 12px; }
    .v-card-body     { padding: 12px 0 4px; }
    #vBackTop        { bottom: 76px; right: 12px; width: 38px; height: 38px; }
}
@media (prefers-reduced-motion: reduce) {
    .hero-saree-base { animation: none !important; }
    .hero-saree-reveal { animation: none !important; opacity: 0.3 !important; }
    .hero-saree-reveal.unfurling { animation: none !important; opacity: 0.3 !important; }
    .hero-saree-content > * { opacity: 1 !important; transform: none !important; transition: none !important; }
    .sr { opacity: 1 !important; transform: none !important; transition: none !important; }
    .v-marquee-track { animation: none !important; }
    .hero-pill-dot { animation: none !important; }
    .particle { animation: none !important; display: none; }
    .hero-saree-border { animation: none !important; opacity: 0.3 !important; transform: scaleX(1) !important; }
    .hero-h1 em::after { animation: none !important; opacity: 0.3 !important; width: 60px !important; }
}

</style>
</head>
<body>

<?php include 'includes/navbar.php'; ?>

<!-- ═══════════════════════════════════════════
     HERO — SAREE UNFURLING WITH LOOPING CONTENT
     ═══════════════════════════════════════════ -->
<section class="hero-stage" id="heroStage" aria-label="Featured collections">

    <div class="hero-saree-container" id="sareeContainer">
        <div class="hero-saree-base" 
             id="heroBaseImage"
             style="background-image: url('<?= htmlspecialchars($heroSlides[0]['img']) ?>');"
             aria-hidden="true"></div>

        <div class="hero-saree-reveal" 
             id="sareeReveal"
             style="background-image: url('<?= htmlspecialchars($heroSlides[2]['img']) ?>');"
             aria-hidden="true"></div>

        <div class="hero-saree-vignette" aria-hidden="true"></div>
        <div class="hero-saree-border" aria-hidden="true"></div>

        <div class="hero-particles" aria-hidden="true">
            <div class="particle"></div>
            <div class="particle"></div>
            <div class="particle"></div>
            <div class="particle"></div>
            <div class="particle"></div>
            <div class="particle"></div>
            <div class="particle"></div>
            <div class="particle"></div>
        </div>
    </div>

    <div class="hero-saree-content" id="heroContent">
        <div id="contentPhase1">
            <div class="hero-pill">
                <span class="hero-pill-dot"></span>
                <span class="hero-pill-text" id="pillText1"><?= htmlspecialchars($heroSlides[0]['eyebrow']) ?></span>
            </div>
            <h1 class="hero-h1">
                <span id="line1_1"><?= htmlspecialchars($heroSlides[0]['line1']) ?></span>
                <em id="line2_1"><?= htmlspecialchars($heroSlides[0]['line2']) ?></em>
            </h1>
            <p class="hero-desc" id="desc1"><?= htmlspecialchars($heroSlides[0]['desc']) ?></p>
            <div class="hero-cta-row">
                <a href="<?= htmlspecialchars($heroSlides[0]['cta']) ?>" class="hero-btn-primary" id="cta1">
                    <?= htmlspecialchars($heroSlides[0]['cta_label']) ?>
                    <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><line x1="5" y1="12" x2="19" y2="12"/><polyline points="12 5 19 12 12 19"/></svg>
                </a>
                <a href="#how-it-works" class="hero-btn-ghost">
                    How It Works
                    <svg width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><line x1="5" y1="12" x2="19" y2="12"/><polyline points="12 5 19 12 12 19"/></svg>
                </a>
            </div>
        </div>

        <div id="contentPhase2" style="display:none;">
            <div class="hero-pill">
                <span class="hero-pill-dot"></span>
                <span class="hero-pill-text" id="pillText2"><?= htmlspecialchars($heroSlides[2]['eyebrow']) ?></span>
            </div>
            <h1 class="hero-h1">
                <span id="line1_2"><?= htmlspecialchars($heroSlides[2]['line1']) ?></span>
                <em id="line2_2"><?= htmlspecialchars($heroSlides[2]['line2']) ?></em>
            </h1>
            <p class="hero-desc" id="desc2"><?= htmlspecialchars($heroSlides[2]['desc']) ?></p>
            <div class="hero-cta-row">
                <a href="<?= htmlspecialchars($heroSlides[2]['cta']) ?>" class="hero-btn-primary" id="cta2">
                    <?= htmlspecialchars($heroSlides[2]['cta_label']) ?>
                    <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><line x1="5" y1="12" x2="19" y2="12"/><polyline points="12 5 19 12 12 19"/></svg>
                </a>
                <a href="#how-it-works" class="hero-btn-ghost">
                    How It Works
                    <svg width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><line x1="5" y1="12" x2="19" y2="12"/><polyline points="12 5 19 12 12 19"/></svg>
                </a>
            </div>
        </div>
    </div>

</section>

<!-- ── ATELIER RIBBON ── -->
<div class="atelier-ribbon">
    <div class="atelier-rule">
        <span>Est. 2024</span>
    </div>
    <p class="atelier-headline">
        The <em>VASTRA</em> Atelier. Every saree carries the hand that wove it.
    </p>
    <div class="atelier-rule">
        <span>Puducherry, India</span>
    </div>
</div>

<!-- ── MARQUEE ── -->
<div class="v-marquee" aria-hidden="true">
    <div class="v-marquee-track-wrap">
        <div class="v-marquee-track">
            <span>Banarasi</span><span class="dot">·</span>
            <span>Kanjivaram</span><span class="dot">·</span>
            <span>Patola</span><span class="dot">·</span>
            <span>Chanderi</span><span class="dot">·</span>
            <span>Organza</span><span class="dot">·</span>
            <span>Velvet</span><span class="dot">·</span>
            <span>Tussar</span><span class="dot">·</span>
            <span>Georgette</span><span class="dot">·</span>
            <span>Banarasi</span><span class="dot">·</span>
            <span>Kanjivaram</span><span class="dot">·</span>
            <span>Patola</span><span class="dot">·</span>
            <span>Chanderi</span><span class="dot">·</span>
            <span>Organza</span><span class="dot">·</span>
            <span>Velvet</span><span class="dot">·</span>
            <span>Tussar</span><span class="dot">·</span>
            <span>Georgette</span><span class="dot">·</span>
        </div>
    </div>
</div>

<!-- ── STATS ── -->
<div class="v-stats">
    <div class="v-stat sr">
        <span class="v-stat-num">500+</span>
        <span class="v-stat-lbl">Premium Sarees</span>
    </div>
    <div class="v-stat sr sr-delay-1">
        <span class="v-stat-num">₹299</span>
        <span class="v-stat-lbl">Starting / Day</span>
    </div>
    <div class="v-stat sr sr-delay-2">
        <span class="v-stat-num">1000+</span>
        <span class="v-stat-lbl">Happy Customers</span>
    </div>
    <div class="v-stat sr sr-delay-3">
        <span class="v-stat-num">100%</span>
        <span class="v-stat-lbl">Refundable Deposit</span>
    </div>
</div>

<!-- ── SHOP BY OCCASION ── -->
<section class="v-section v-section--white">
    <div class="sr">
        <span class="v-eyebrow">Dress for the moment</span>
        <h2 class="v-heading">Shop by Occasion</h2>
        <div class="v-rule"></div>
        <p class="v-sub" style="margin-top:14px;">What are you dressing up for?</p>
    </div>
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
    <div class="v-occasion-grid sr">
        <?php foreach ($occ as $idx => $name): ?>
        <a href="<?= url('browse.php?occasion=' . $name) ?>" class="v-occ-card" style="transition-delay:<?= $idx * 0.05 ?>s;">
            <img src="<?= htmlspecialchars($occasionImages[$name]) ?>" alt="<?= $name ?> sarees" loading="lazy">
            <div class="v-occ-overlay"></div>
            <div class="v-occ-label">
                <span class="v-occ-label-text"><?= $name ?></span>
            </div>
        </a>
        <?php endforeach; ?>
    </div>
</section>

<!-- ── NEW ARRIVALS ── -->
<?php if (!empty($newArrivals)):
    $badgeRank = function($s) {
        $b = strtolower($s['badge'] ?? '');
        if ($b === 'premium') return 0;
        if ($b === 'popular') return 1;
        if ($b === 'new')     return 2;
        return 3;
    };
    $curatedArrivals = $newArrivals;
    usort($curatedArrivals, function($a, $b) use ($badgeRank) {
        return $badgeRank($a) <=> $badgeRank($b);
    });

    $naResolveSrc = function($item) use ($occasionPhotoMap, $defaultPhotoId) {
        $img = $item['image'];
        if (!empty($img)) {
            return str_starts_with($img, 'http') ? $img : url('uploads/sarees/') . $img;
        }
        return 'https://images.unsplash.com/' . ($occasionPhotoMap[$item['occasion'] ?? ''] ?? $defaultPhotoId) . '?w=800&q=80';
    };

    $naFeature   = $curatedArrivals[0] ?? null;
    $naSecondary = array_slice($curatedArrivals, 1, 2);
    $naRow       = array_slice($curatedArrivals, 3, 4);
?>
<section class="v-section v-section--linen">
    <div class="v-na-head sr">
        <div class="v-na-head-text">
            <span class="v-eyebrow">Just In</span>
            <h2 class="v-heading">New Arrivals</h2>
            <div class="v-rule"></div>
            <p class="v-sub">This week's most coveted pieces, curated for you</p>
        </div>
        <a href="<?= url("browse.php?badge=New") ?>" class="v-na-cta-top">
            View All New Arrivals
            <svg width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><line x1="5" y1="12" x2="19" y2="12"/><polyline points="12 5 19 12 12 19"/></svg>
        </a>
    </div>

    <?php if ($naFeature): ?>
    <div class="v-na-composition sr sr-delay-1">
        <?php
            $featBadge = getBadgeStyle($naFeature['badge'] ?? '');
            $featSrc   = $naResolveSrc($naFeature);
        ?>
        <a href="<?= url('product.php?id=' . $naFeature['id']) ?>" class="v-na-feature">
            <img src="<?= htmlspecialchars($featSrc) ?>" alt="<?= htmlspecialchars($naFeature['name']) ?>" loading="lazy">
            <div class="v-na-feature-scrim"></div>
            <?php if (!empty($naFeature['badge'])): ?>
                <span class="v-na-feature-tag" style="background:<?= $featBadge['bg'] ?>; color:<?= $featBadge['color'] ?>;"><?= htmlspecialchars($naFeature['badge']) ?></span>
            <?php endif; ?>
            <div class="v-na-feature-info">
                <span class="v-na-feature-eyebrow">Editor's Pick</span>
                <div class="v-na-feature-name"><?= htmlspecialchars($naFeature['name']) ?></div>
                <div class="v-na-feature-meta"><?= htmlspecialchars($naFeature['occasion']) ?> · <?= htmlspecialchars($naFeature['fabric']) ?></div>
                <div class="v-na-feature-price-row">
                    <span class="v-na-feature-price">₹<?= number_format($naFeature['price_per_day']) ?><span>/ day</span></span>
                    <span class="v-na-feature-deposit">+₹<?= number_format($naFeature['deposit_amount']) ?> deposit</span>
                </div>
            </div>
        </a>

        <div class="v-na-stack">
            <?php foreach ($naSecondary as $item):
                $secBadge = getBadgeStyle($item['badge'] ?? '');
                $secSrc   = $naResolveSrc($item);
            ?>
            <a href="<?= url('product.php?id=' . $item['id']) ?>" class="v-na-secondary">
                <img src="<?= htmlspecialchars($secSrc) ?>" alt="<?= htmlspecialchars($item['name']) ?>" loading="lazy">
                <div class="v-na-secondary-scrim"></div>
                <?php if (!empty($item['badge'])): ?>
                    <span class="v-na-secondary-tag" style="background:<?= $secBadge['bg'] ?>; color:<?= $secBadge['color'] ?>;"><?= htmlspecialchars($item['badge']) ?></span>
                <?php endif; ?>
                <div class="v-na-secondary-info">
                    <div class="v-na-secondary-name"><?= htmlspecialchars($item['name']) ?></div>
                    <div class="v-na-secondary-price">₹<?= number_format($item['price_per_day']) ?><span>/ day</span></div>
                </div>
            </a>
            <?php endforeach; ?>
        </div>
    </div>
    <?php endif; ?>

    <?php if (!empty($naRow)): ?>
    <div class="v-na-row">
        <?php foreach ($naRow as $idx => $item):
            $miniBadge = getBadgeStyle($item['badge'] ?? '');
            $miniSrc   = $naResolveSrc($item);
        ?>
        <a href="<?= url('product.php?id=' . $item['id']) ?>" class="v-na-mini sr" style="transition-delay:<?= 0.15 + ($idx * 0.06) ?>s;">
            <div class="v-na-mini-img">
                <img src="<?= htmlspecialchars($miniSrc) ?>" alt="<?= htmlspecialchars($item['name']) ?>" loading="lazy">
                <?php if (!empty($item['badge'])): ?>
                    <span class="v-na-mini-tag" style="background:<?= $miniBadge['bg'] ?>; color:<?= $miniBadge['color'] ?>;"><?= htmlspecialchars($item['badge']) ?></span>
                <?php endif; ?>
            </div>
            <div class="v-na-mini-name"><?= htmlspecialchars($item['name']) ?></div>
            <div class="v-na-mini-price">₹<?= number_format($item['price_per_day']) ?><span>/ day</span></div>
        </a>
        <?php endforeach; ?>
    </div>
    <?php endif; ?>
</section>
<?php endif; ?>

<!-- ── FEATURED SAREES ── -->
<section class="v-section v-section--white">
    <div class="sr" style="margin-bottom: clamp(32px, 4vw, 48px);">
        <span class="v-eyebrow">Handpicked for you</span>
        <h2 class="v-heading">Featured Sarees</h2>
        <div class="v-rule"></div>
        <p class="v-sub" style="margin-top:12px;">Curated picks for the season</p>
    </div>

    <?php if (empty($featured)): ?>
        <div style="text-align:center; padding:60px; color:var(--muted);">
            <div style="font-size:40px; margin-bottom:12px;">🥻</div>
            <p>No sarees added yet.</p>
        </div>
    <?php else: ?>
        <div class="v-grid">
            <?php foreach ($featured as $i => $saree):
                $img = $saree['image'];
                $src = !empty($img)
                    ? (str_starts_with($img, 'http') ? $img : url('uploads/sarees/') . $img)
                    : 'https://images.unsplash.com/' . ($occasionPhotoMap[$saree['occasion'] ?? ''] ?? $defaultPhotoId) . '?w=600&q=80';
                $isWished     = in_array($saree['id'], $wishlisted);
                $badgeStyle   = getBadgeStyle($saree['badge'] ?? '');
                $sc           = $sareeSVGs[$saree['id'] % count($sareeSVGs)];
                $svgFallback  = "this.onerror=null;this.style.display='none';this.insertAdjacentHTML('afterend','<svg viewBox=\\'0 0 280 300\\' xmlns=\\'http://www.w3.org/2000/svg\\' style=\\'width:100%;height:100%;display:block;position:absolute;inset:0\\'><rect width=\\'280\\' height=\\'300\\' fill=\\'{$sc[0]}\\'/><polygon points=\\'140,65 210,130 140,200 70,130\\' fill=\\'{$sc[2]}\\'/><polygon points=\\'140,85 195,130 140,180 85,130\\' fill=\\'{$sc[1]}\\' opacity=\\'0.5\\'/><circle cx=\\'140\\' cy=\\'130\\' r=\\'8\\' fill=\\'{$sc[1]}\\'/><rect x=\\'18\\' y=\\'258\\' width=\\'244\\' height=\\'32\\' fill=\\'{$sc[2]}\\' opacity=\\'0.85\\'/></svg>')";
            ?>
            <div class="v-card sr" style="transition-delay:<?= min($i * 0.07, 0.35) ?>s;">
                <div class="v-card-img">
                    <img src="<?= htmlspecialchars($src) ?>"
                         alt="<?= htmlspecialchars($saree['name']) ?>"
                         loading="lazy"
                         onerror="<?= htmlspecialchars($svgFallback) ?>">

                    <?php if (!empty($saree['badge'])): ?>
                        <span class="v-card-badge" style="background:<?= $badgeStyle['bg'] ?>; color:<?= $badgeStyle['color'] ?>;">
                            <?= htmlspecialchars($saree['badge']) ?>
                        </span>
                    <?php endif; ?>

                    <button class="v-card-wish <?= $isWished ? 'wishlisted' : '' ?>"
                            onclick="event.preventDefault(); toggleWishlist(<?= $saree['id'] ?>, this)"
                            title="<?= $isWished ? 'Remove from wishlist' : 'Add to wishlist' ?>">
                        <svg viewBox="0 0 24 24" xmlns="http://www.w3.org/2000/svg">
                            <path d="M12 20.5s-7.5-4.6-10.2-9.4C.3 8.1 1.6 4.8 4.6 3.8c2-.7 4 0 5.4 1.9.3.4 1.6.4 1.9 0C13.4 3.8 15.4 3.1 17.4 3.8c3 1 4.3 4.3 2.8 7.3C17.5 15.9 12 20.5 12 20.5z"/>
                        </svg>
                    </button>

                    <div class="v-card-overlay">
                        <a href="<?= url('product.php?id=' . $saree['id']) ?>" class="v-card-qv">Quick View</a>
                    </div>
                </div>
                <div class="v-card-body">
                    <div class="v-card-name"><?= htmlspecialchars($saree['name']) ?></div>
                    <div class="v-card-meta"><?= htmlspecialchars($saree['occasion']) ?> · <?= htmlspecialchars($saree['fabric']) ?></div>
                    <div class="v-card-price-row">
                        <span class="v-card-price-main">₹<?= number_format($saree['price_per_day']) ?></span>
                        <span class="v-card-price-unit">/ day</span>
                        <span class="v-card-deposit">+₹<?= number_format($saree['deposit_amount']) ?> dep.</span>
                    </div>
                    <a href="<?= url('product.php?id=' . $saree['id']) ?>" class="v-card-cta">Rent Now</a>
                </div>
            </div>
            <?php endforeach; ?>
        </div>
        <div style="text-align:center; margin-top:clamp(36px, 5vw, 56px);">
            <a href="<?= url("browse.php") ?>" class="v-cta-gold">
                View All Sarees
                <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><line x1="5" y1="12" x2="19" y2="12"/><polyline points="12 5 19 12 12 19"/></svg>
            </a>
        </div>
    <?php endif; ?>
</section>

<!-- ── HOW IT WORKS ── -->
<section id="how-it-works" class="v-section v-section--linen">
    <div class="sr" style="margin-bottom:0;">
        <span class="v-eyebrow">Simple & transparent</span>
        <h2 class="v-heading">How It Works</h2>
        <div class="v-rule"></div>
        <p class="v-sub" style="margin-top:12px;">Your dream saree, delivered in four steps</p>
    </div>
    <div class="v-steps">
        <div class="v-step sr sr-delay-1">
            <div class="v-step-circle">🔍</div>
            <div class="v-step-num">01</div>
            <div class="v-step-title">Browse</div>
            <p class="v-step-desc">Explore our curated collection and find your perfect saree</p>
        </div>
        <div class="v-step sr sr-delay-2">
            <div class="v-step-circle">📅</div>
            <div class="v-step-num">02</div>
            <div class="v-step-title">Select Dates</div>
            <p class="v-step-desc">Pick your rental window — even for a single day</p>
        </div>
        <div class="v-step sr sr-delay-3">
            <div class="v-step-circle">💳</div>
            <div class="v-step-num">03</div>
            <div class="v-step-title">Book & Pay</div>
            <p class="v-step-desc">Secure checkout — rental fee plus fully refundable deposit</p>
        </div>
        <div class="v-step sr sr-delay-4">
            <div class="v-step-circle">🔄</div>
            <div class="v-step-num">04</div>
            <div class="v-step-title">Return & Refund</div>
            <p class="v-step-desc">Return safely, get your deposit back within 48 hours</p>
        </div>
    </div>
</section>

<!-- ── WHY VASTRA ── -->
<section class="v-section v-section--dark">
    <div class="sr" style="margin-bottom:0;">
        <span class="v-eyebrow v-eyebrow--light">Our promise</span>
        <h2 class="v-heading v-heading--gold">Why VASTRA™?</h2>
        <div class="v-rule"></div>
        <p class="v-sub v-sub--light" style="margin-top:12px;">More than a rental — an experience</p>
    </div>
    <div class="v-why-grid">
        <div class="v-why-card sr sr-delay-1">
            <span class="v-why-icon">🥻</span>
            <div class="v-why-title">Premium Quality</div>
            <p class="v-why-desc">Dry-cleaned and individually inspected before every rental</p>
        </div>
        <div class="v-why-card sr sr-delay-2">
            <span class="v-why-icon">💰</span>
            <div class="v-why-title">Save Up to 90%</div>
            <p class="v-why-desc">Wear designer sarees at a fraction of the purchase price</p>
        </div>
        <div class="v-why-card sr sr-delay-3">
            <span class="v-why-icon">🚚</span>
            <div class="v-why-title">Free Delivery</div>
            <p class="v-why-desc">Doorstep delivery and free return pickup — zero hassle</p>
        </div>
        <div class="v-why-card sr sr-delay-4">
            <span class="v-why-icon">🔒</span>
            <div class="v-why-title">Secure Deposit</div>
            <p class="v-why-desc">100% refundable deposit returned after every safe return</p>
        </div>
    </div>
</section>

<!-- ── TESTIMONIALS ── -->
<section class="v-section v-section--white">
    <div class="sr" style="margin-bottom: clamp(32px, 4vw, 48px);">
        <span class="v-eyebrow">Real experiences</span>
        <h2 class="v-heading">What Our Customers Say</h2>
        <div class="v-rule"></div>
    </div>
    <div class="v-test-grid">
        <div class="v-test-card sr sr-delay-1">
            <p class="v-test-text">Absolutely stunning saree! Saved ₹25,000 by renting instead of buying. The quality exceeded every expectation. Will definitely come back for every function.</p>
            <div class="v-test-author">
                <div class="v-test-avatar">P</div>
                <div>
                    <div class="v-test-name">Priya R.</div>
                    <div class="v-test-loc">Chennai</div>
                </div>
            </div>
        </div>
        <div class="v-test-card sr sr-delay-2">
            <p class="v-test-text">The saree arrived perfectly packed with a beautiful presentation. Quality was even better than I imagined — genuinely felt like I was wearing something bought for lakhs.</p>
            <div class="v-test-author">
                <div class="v-test-avatar">M</div>
                <div>
                    <div class="v-test-name">Meena S.</div>
                    <div class="v-test-loc">Coimbatore</div>
                </div>
            </div>
        </div>
        <div class="v-test-card sr sr-delay-3">
            <p class="v-test-text">Rented three different sarees for three separate functions — everyone thought I owned them. VASTRA is just the smartest thing to happen to getting dressed.</p>
            <div class="v-test-author">
                <div class="v-test-avatar">A</div>
                <div>
                    <div class="v-test-name">Ananya K.</div>
                    <div class="v-test-loc">Puducherry</div>
                </div>
            </div>
        </div>
    </div>
</section>

<?php include 'includes/footer.php'; ?>

<!-- Back to top -->
<button id="vBackTop" aria-label="Back to top">
    <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><polyline points="18 15 12 9 6 15"/></svg>
</button>

<div id="toast"></div>
<script>const SITE_URL = '<?= SITE_URL ?>';</script>
<script src="<?= url('js/main.js') ?>"></script>
<script>
(function () {
'use strict';

// ── SAREE UNFURLING WITH LOOPING CONTENT ──
const revealEl = document.getElementById('sareeReveal');
const content = document.getElementById('heroContent');
const phase1 = document.getElementById('contentPhase1');
const phase2 = document.getElementById('contentPhase2');
const baseImage = document.getElementById('heroBaseImage');

// ── STORE BOTH IMAGES ──
const originalImage = "<?= htmlspecialchars($heroSlides[0]['img']) ?>";
const festivalImage = "<?= htmlspecialchars($heroSlides[2]['img']) ?>";

if (revealEl && content) {
    const isTouch = window.matchMedia('(pointer: coarse)').matches || 'ontouchstart' in window;
    const isDesktop = window.matchMedia('(hover: hover) and (pointer: fine)').matches;
    
    let isFestivalMode = false;
    let isTransitioning = false;
    let loopTimer = null;
    let isPaused = false;
    
    // ── TRIGGER UNFURLING ANIMATION ──
    function triggerUnfurling(callback) {
        revealEl.classList.remove('unfurling');
        revealEl.classList.remove('mobile-drape');
        revealEl.style.opacity = '0';
        revealEl.style.clipPath = 'inset(0 100% 0 0)';
        
        // Force reflow
        void revealEl.offsetWidth;
        
        if (isDesktop || !isTouch) {
            revealEl.classList.add('unfurling');
        } else {
            revealEl.classList.add('mobile-drape');
        }
        
        setTimeout(() => {
            if (callback) callback();
        }, 3200);
    }
    
    // ── SWITCH TO FESTIVAL ──
    function transitionToFestival() {
        if (isTransitioning || isFestivalMode) return;
        isTransitioning = true;
        isFestivalMode = true;
        
        // Phase 1 fade out (faster)
        phase1.style.transition = 'opacity 0.3s ease, transform 0.3s ease';
        phase1.style.opacity = '0';
        phase1.style.transform = 'translateY(-10px)';
        
        setTimeout(() => {
            // Change image to festival
            baseImage.style.transition = 'opacity 0.5s ease';
            baseImage.style.opacity = '0';
            
            setTimeout(() => {
                baseImage.style.backgroundImage = "url('" + festivalImage + "')";
                baseImage.style.opacity = '1';
            }, 300);
        }, 200);
        
        setTimeout(() => {
            // Show Phase 2
            phase1.style.display = 'none';
            phase2.style.display = 'block';
            phase2.style.opacity = '0';
            phase2.style.transform = 'translateY(15px)';
            phase2.style.transition = 'opacity 0.4s ease, transform 0.4s ease';
            
            setTimeout(() => {
                phase2.style.opacity = '1';
                phase2.style.transform = 'translateY(0)';
                isTransitioning = false;
                
                // ── LOOP: Switch back to original after 2 seconds ──
                clearTimeout(loopTimer);
                if (!isPaused) {
                    loopTimer = setTimeout(() => {
                        transitionToOriginal();
                    }, 2000);
                }
            }, 100);
        }, 600);
    }
    
    // ── SWITCH BACK TO ORIGINAL ──
    function transitionToOriginal() {
        if (isTransitioning || !isFestivalMode) return;
        isTransitioning = true;
        isFestivalMode = false;
        
        // Phase 2 fade out (faster)
        phase2.style.transition = 'opacity 0.3s ease, transform 0.3s ease';
        phase2.style.opacity = '0';
        phase2.style.transform = 'translateY(-10px)';
        
        setTimeout(() => {
            // Change image back to original
            baseImage.style.transition = 'opacity 0.5s ease';
            baseImage.style.opacity = '0';
            
            setTimeout(() => {
                baseImage.style.backgroundImage = "url('" + originalImage + "')";
                baseImage.style.opacity = '1';
            }, 300);
        }, 200);
        
        setTimeout(() => {
            // Show Phase 1
            phase2.style.display = 'none';
            phase1.style.display = 'block';
            phase1.style.opacity = '0';
            phase1.style.transform = 'translateY(15px)';
            phase1.style.transition = 'opacity 0.4s ease, transform 0.4s ease';
            
            setTimeout(() => {
                phase1.style.opacity = '1';
                phase1.style.transform = 'translateY(0)';
                isTransitioning = false;
                
                // ── LOOP: Switch to festival after 2 seconds ──
                clearTimeout(loopTimer);
                if (!isPaused) {
                    loopTimer = setTimeout(() => {
                        transitionToFestival();
                    }, 2000);
                }
            }, 100);
        }, 600);
    }
    
    // ── TRIGGER PHASE 1 CONTENT ──
    function showPhase1() {
        phase1.style.display = 'block';
        phase1.style.opacity = '0';
        phase1.style.transform = 'translateY(20px)';
        
        setTimeout(() => {
            phase1.style.opacity = '1';
            phase1.style.transform = 'translateY(0)';
            content.classList.add('loaded');
            
            // Start loop after content loads
            setTimeout(() => {
                if (!isPaused) {
                    transitionToFestival();
                }
            }, 2000);
        }, 100);
    }
    
    // ── PAUSE / RESUME LOOP ON HOVER ──
    if (isDesktop) {
        const container = document.getElementById('sareeContainer');
        
        container.addEventListener('mouseenter', function() {
            isPaused = true;
            clearTimeout(loopTimer);
        });
        
        container.addEventListener('mouseleave', function() {
            isPaused = false;
            clearTimeout(loopTimer);
            // Resume after 1 second
            setTimeout(() => {
                if (!isPaused) {
                    if (isFestivalMode) {
                        loopTimer = setTimeout(() => {
                            transitionToOriginal();
                        }, 1000);
                    } else {
                        loopTimer = setTimeout(() => {
                            transitionToFestival();
                        }, 1000);
                    }
                }
            }, 500);
        });
    }
    
    // ── INITIAL LOAD ──
    setTimeout(() => {
        triggerUnfurling(function() {
            showPhase1();
        });
    }, 400);
    
    // ── FALLBACK ──
    setTimeout(() => {
        if (revealEl.style.opacity === '0') {
            revealEl.style.opacity = '1';
            revealEl.style.clipPath = 'inset(0 0% 0 0)';
        }
    }, 4000);
}

// ── WISHLIST ──
window.toggleWishlist = function(sareeId, btn) {
    if (typeof ajaxFetch !== 'function') {
        window.location.href = '<?= url('login.php') ?>'; return;
    }
    ajaxFetch('<?= url('ajax/toggle-wishlist.php') ?>', {
        method: 'POST',
        body: JSON.stringify({ saree_id: sareeId })
    }).then(r => r.json()).then(data => {
        if (data.success) {
            btn.classList.toggle('wishlisted', data.wishlisted);
            if (typeof showToast === 'function') showToast(data.message);
        }
    }).catch(() => {
        if (typeof showToast === 'function') showToast('Please login to add to wishlist');
        setTimeout(() => { window.location.href = '<?= url('login.php') ?>'; }, 1200);
    });
};

// ── SCROLL REVEAL ──
(function () {
    const els = document.querySelectorAll('.sr');
    if (!els.length) return;
    const io = new IntersectionObserver((entries) => {
        entries.forEach(e => {
            if (e.isIntersecting) { e.target.classList.add('visible'); io.unobserve(e.target); }
        });
    }, { threshold: 0.12, rootMargin: '0px 0px -40px 0px' });
    els.forEach(el => io.observe(el));
})();

// ── BACK TO TOP ──
(function () {
    const btn = document.getElementById('vBackTop');
    if (!btn) return;
    window.addEventListener('scroll', () => btn.classList.toggle('visible', window.scrollY > 500), { passive: true });
    btn.addEventListener('click', () => window.scrollTo({ top: 0, behavior: 'smooth' }));
})();

})();
</script>
</body>
</html>