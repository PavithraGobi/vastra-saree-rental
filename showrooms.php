<?php
require_once 'config/db.php';
require_once 'includes/auth.php';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Showrooms — VASTRA™</title>
    <link rel="icon" type="image/svg+xml" href="<?= asset("favicon.svg") ?>">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Playfair+Display:ital,wght@0,400;0,500;0,600;0,700;0,800;1,400;1,500;1,600;1,700&family=DM+Sans:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="<?= url("css/style.css") ?>">
    <style>
        /* ============================================================
           SHOWROOMS - ULTRA PREMIUM REFINED
           ============================================================ */
        
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }
        
        body {
            background: #F8F5F0;
            font-family: 'DM Sans', sans-serif;
        }
        
        /* ─── BANNER ─── */
        .page-banner {
            background: linear-gradient(135deg, #1A0A0C 0%, #2C1215 60%, #3D1A1F 100%);
            padding: 60px 5% 50px;
            text-align: center;
            position: relative;
        }
        
        .page-banner::after {
            content: '';
            position: absolute;
            bottom: 0;
            left: 20%;
            right: 20%;
            height: 2px;
            background: linear-gradient(90deg, transparent, #C9A84C, transparent);
            opacity: 0.3;
        }
        
        .page-banner h1 {
            font-family: 'Playfair Display', serif;
            font-size: 2.8rem;
            font-weight: 600;
            color: #FFFFFF;
            letter-spacing: 1px;
        }
        
        .page-banner p {
            color: rgba(255,255,255,0.35);
            font-size: 0.95rem;
            font-weight: 300;
            margin-top: 4px;
            letter-spacing: 0.5px;
        }
        
        /* ─── CITY TABS ─── */
        .tabs-wrap {
            max-width: 1100px;
            margin: -18px auto 0;
            padding: 0 5%;
            position: relative;
            z-index: 2;
        }
        
        .tabs {
            display: flex;
            justify-content: center;
            flex-wrap: wrap;
            gap: 4px;
            background: #fff;
            border-radius: 14px;
            padding: 5px;
            box-shadow: 0 4px 20px rgba(0,0,0,0.04);
            border: 1px solid rgba(201,168,76,0.06);
        }
        
        .tab {
            padding: 8px 20px;
            border: none;
            border-radius: 10px;
            font-size: 0.72rem;
            font-weight: 500;
            color: #8A7A6A;
            cursor: pointer;
            transition: all 0.25s ease;
            font-family: 'DM Sans', sans-serif;
            background: transparent;
            letter-spacing: 0.3px;
        }
        
        .tab:hover {
            color: #2C1215;
            background: #F5F0E8;
        }
        
        .tab.active {
            background: #2C1215;
            color: #C9A84C;
        }
        
        .tab .icon {
            margin-right: 4px;
        }
        
        /* ─── CONTENT ─── */
        .content {
            max-width: 1100px;
            margin: 0 auto;
            padding: 40px 5% 50px;
        }
        
        .header-row {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 28px;
            flex-wrap: wrap;
            gap: 8px;
        }
        
        .header-row .left {
            display: flex;
            align-items: center;
            gap: 10px;
        }
        
        .header-row .left .marker {
            font-size: 1.1rem;
            color: #C9A84C;
            opacity: 0.5;
        }
        
        .header-row .left h2 {
            font-family: 'Playfair Display', serif;
            font-size: 1.15rem;
            font-weight: 600;
            color: #2C1215;
        }
        
        .header-row .left .sub {
            color: #8A7A6A;
            font-size: 0.75rem;
            font-weight: 300;
        }
        
        .header-row .count {
            font-size: 0.7rem;
            color: #8A7A6A;
            background: #F0EBE5;
            padding: 2px 14px;
            border-radius: 20px;
        }
        
        /* ─── GRID ─── */
        .grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(min(300px, 100%), 1fr));
            gap: 24px;
        }
        
        /* ─── CARD ─── */
        .card {
            background: #fff;
            border-radius: 16px;
            overflow: hidden;
            border: 1px solid rgba(201,168,76,0.06);
            transition: all 0.3s ease;
            box-shadow: 0 2px 12px rgba(0,0,0,0.02);
        }
        
        .card:hover {
            transform: translateY(-3px);
            border-color: rgba(201,168,76,0.2);
            box-shadow: 0 8px 30px rgba(0,0,0,0.06);
        }
        
        /* ─── IMAGE ─── */
        .card-img {
            height: 170px;
            overflow: hidden;
            position: relative;
            background: #F0EBE5;
        }
        
        .card-img img {
            width: 100%;
            height: 100%;
            object-fit: cover;
            transition: transform 0.4s ease;
        }
        
        .card:hover .card-img img {
            transform: scale(1.03);
        }
        
        .card-img .tag {
            position: absolute;
            top: 12px;
            left: 12px;
            padding: 2px 12px;
            border-radius: 20px;
            font-size: 0.5rem;
            font-weight: 600;
            letter-spacing: 0.8px;
            text-transform: uppercase;
            background: #C9A84C;
            color: #1A0A0C;
        }
        
        .card-img .tag.gold {
            background: #C9A84C;
            color: #1A0A0C;
        }
        
        .card-img .tag.dark {
            background: rgba(44,18,21,0.85);
            color: #C9A84C;
        }
        
        .card-img .overlay {
            position: absolute;
            inset: 0;
            background: linear-gradient(0deg, rgba(26,10,12,0.1) 0%, transparent 60%);
        }
        
        /* ─── BODY ─── */
        .card-body {
            padding: 16px 18px 18px;
        }
        
        .card-body .name {
            font-family: 'Playfair Display', serif;
            font-size: 0.95rem;
            font-weight: 600;
            color: #2C1215;
        }
        
        .card-body .type {
            font-size: 0.68rem;
            color: #8A7A6A;
            font-weight: 300;
            margin-bottom: 8px;
        }
        
        .card-body .address {
            display: flex;
            align-items: flex-start;
            gap: 6px;
            font-size: 0.72rem;
            color: #8A7A6A;
            line-height: 1.5;
            margin-bottom: 10px;
        }
        
        .card-body .address svg {
            flex-shrink: 0;
            margin-top: 2px;
            opacity: 0.3;
            width: 13px;
            height: 13px;
        }
        
        /* ─── DETAILS ─── */
        .details {
            display: flex;
            flex-wrap: wrap;
            gap: 6px 16px;
            padding-top: 10px;
            border-top: 1px solid #F0EBE5;
            margin-bottom: 12px;
        }
        
        .details .item {
            display: flex;
            align-items: center;
            gap: 4px;
            font-size: 0.65rem;
            color: #8A7A6A;
        }
        
        .details .item svg {
            opacity: 0.3;
            width: 12px;
            height: 12px;
            flex-shrink: 0;
        }
        
        .details .item .val {
            color: #2C1215;
            font-weight: 500;
        }
        
        /* ─── BUTTONS ─── */
        .actions {
            display: flex;
            gap: 6px;
        }
        
        .btn-primary,
        .btn-secondary {
            flex: 1;
            padding: 7px 12px;
            border-radius: 8px;
            font-size: 0.62rem;
            font-weight: 600;
            letter-spacing: 0.5px;
            text-transform: uppercase;
            cursor: pointer;
            transition: all 0.25s ease;
            font-family: 'DM Sans', sans-serif;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 4px;
            text-decoration: none;
            min-height: 32px;
        }
        
        .btn-primary {
            background: #2C1215;
            color: #C9A84C;
            border: none;
        }
        
        .btn-primary:hover {
            background: #1A0A0C;
            transform: translateY(-1px);
            box-shadow: 0 4px 14px rgba(44,18,21,0.12);
        }
        
        .btn-secondary {
            background: transparent;
            color: #8A7A6A;
            border: 1px solid #E8E0D8;
        }
        
        .btn-secondary:hover {
            border-color: #C9A84C;
            color: #2C1215;
            background: rgba(201,168,76,0.04);
        }
        
        .btn-primary svg,
        .btn-secondary svg {
            width: 11px;
            height: 11px;
            flex-shrink: 0;
        }
        
        /* ─── DELIVERY ─── */
        .delivery {
            background: #fff;
            padding: 44px 5% 48px;
            border-top: 1px solid rgba(201,168,76,0.06);
            border-bottom: 1px solid rgba(201,168,76,0.06);
        }
        
        .delivery .head {
            text-align: center;
            max-width: 500px;
            margin: 0 auto 28px;
        }
        
        .delivery .head h2 {
            font-family: 'Playfair Display', serif;
            font-size: 1.6rem;
            font-weight: 600;
            color: #2C1215;
        }
        
        .delivery .head p {
            color: #8A7A6A;
            font-size: 0.85rem;
            font-weight: 300;
        }
        
        .delivery-grid {
            display: grid;
            grid-template-columns: repeat(3, 1fr);
            gap: 20px;
            max-width: 900px;
            margin: 0 auto;
        }
        
        .delivery-item {
            background: #FAF8F5;
            border-radius: 12px;
            padding: 24px 16px;
            text-align: center;
            border: 1px solid rgba(201,168,76,0.04);
            transition: all 0.3s ease;
        }
        
        .delivery-item:hover {
            border-color: rgba(201,168,76,0.15);
            transform: translateY(-2px);
        }
        
        .delivery-item .icon {
            font-size: 2rem;
            display: block;
            margin-bottom: 6px;
        }
        
        .delivery-item h4 {
            font-family: 'Playfair Display', serif;
            font-size: 0.9rem;
            font-weight: 600;
            color: #2C1215;
        }
        
        .delivery-item p {
            font-size: 0.7rem;
            color: #8A7A6A;
            font-weight: 300;
        }
        
        /* ─── CTA ─── */
        .cta {
            text-align: center;
            padding: 44px 5%;
            background: linear-gradient(135deg, #1A0A0C 0%, #2C1215 100%);
        }
        
        .cta h2 {
            font-family: 'Playfair Display', serif;
            font-size: 1.6rem;
            font-weight: 600;
            color: #fff;
        }
        
        .cta p {
            color: rgba(255,255,255,0.3);
            font-size: 0.85rem;
            margin: 2px 0 18px;
        }
        
        .cta .btn {
            display: inline-block;
            padding: 10px 32px;
            background: #C9A84C;
            color: #1A0A0C;
            border-radius: 10px;
            text-decoration: none;
            font-weight: 600;
            font-size: 0.78rem;
            letter-spacing: 0.5px;
            transition: all 0.3s ease;
            font-family: 'DM Sans', sans-serif;
        }
        
        .cta .btn:hover {
            background: #D4B85C;
            transform: translateY(-2px);
            box-shadow: 0 6px 24px rgba(201,168,76,0.15);
        }
        
        /* ─── TOAST ─── */
        .toast {
            position: fixed;
            bottom: 24px;
            right: 24px;
            padding: 10px 20px;
            border-radius: 10px;
            background: #2C1215;
            color: #C9A84C;
            font-size: 0.78rem;
            font-weight: 500;
            box-shadow: 0 6px 24px rgba(0,0,0,0.12);
            z-index: 999;
            display: none;
            animation: fadeUp 0.3s ease forwards;
            font-family: 'DM Sans', sans-serif;
        }
        
        @keyframes fadeUp {
            from { opacity: 0; transform: translateY(12px); }
            to { opacity: 1; transform: translateY(0); }
        }
        
        /* ─── RESPONSIVE ─── */
        @media (max-width: 900px) {
            .grid { grid-template-columns: 1fr 1fr; gap: 18px; }
            .delivery-grid { grid-template-columns: 1fr 1fr; gap: 14px; }
        }
        
        @media (max-width: 768px) {
            .page-banner { padding: 40px 4% 32px; }
            .page-banner h1 { font-size: 2rem; }
            .page-banner p { font-size: 0.82rem; }
            
            .tabs { padding: 4px; gap: 3px; border-radius: 12px; }
            .tab { padding: 6px 14px; font-size: 0.65rem; border-radius: 8px; }
            
            .content { padding: 28px 4% 36px; }
            .header-row .left h2 { font-size: 1rem; }
            .header-row .left .sub { font-size: 0.7rem; }
            
            .grid { grid-template-columns: 1fr; gap: 16px; }
            .card-img { height: 160px; }
            .card-body { padding: 14px 16px 16px; }
            
            .delivery { padding: 32px 4% 36px; }
            .delivery .head h2 { font-size: 1.3rem; }
            .delivery-grid { grid-template-columns: 1fr; gap: 12px; }
            .delivery-item { padding: 18px 14px; }
            
            .cta { padding: 32px 4%; }
            .cta h2 { font-size: 1.3rem; }
            .cta p { font-size: 0.78rem; }
            .cta .btn { padding: 9px 26px; font-size: 0.72rem; }
            
            .actions { flex-direction: column; gap: 4px; }
            .btn-primary, .btn-secondary { padding: 7px 10px; font-size: 0.6rem; min-height: 30px; }
        }
        
        @media (max-width: 480px) {
            .page-banner { padding: 28px 4% 24px; }
            .page-banner h1 { font-size: 1.5rem; }
            .page-banner p { font-size: 0.72rem; }
            
            .tab { padding: 4px 10px; font-size: 0.58rem; border-radius: 6px; }
            .tab .icon { margin-right: 2px; }
            
            .content { padding: 20px 4% 28px; }
            .header-row { flex-direction: column; align-items: flex-start; gap: 4px; margin-bottom: 18px; }
            .header-row .left h2 { font-size: 0.95rem; }
            .header-row .left .sub { font-size: 0.65rem; }
            .header-row .count { font-size: 0.6rem; padding: 1px 10px; }
            
            .card-img { height: 140px; }
            .card-img .tag { font-size: 0.45rem; padding: 2px 8px; top: 8px; left: 8px; }
            .card-body { padding: 12px 14px 14px; }
            .card-body .name { font-size: 0.85rem; }
            .card-body .type { font-size: 0.6rem; margin-bottom: 6px; }
            .card-body .address { font-size: 0.65rem; gap: 4px; margin-bottom: 8px; }
            .card-body .address svg { width: 11px; height: 11px; }
            
            .details { gap: 4px 12px; padding-top: 8px; margin-bottom: 10px; }
            .details .item { font-size: 0.58rem; }
            .details .item svg { width: 10px; height: 10px; }
            
            .btn-primary, .btn-secondary { padding: 6px 10px; font-size: 0.55rem; min-height: 28px; border-radius: 6px; }
            .btn-primary svg, .btn-secondary svg { width: 10px; height: 10px; }
            
            .delivery .head h2 { font-size: 1.1rem; }
            .delivery .head p { font-size: 0.72rem; }
            .delivery-item { padding: 14px 12px; }
            .delivery-item .icon { font-size: 1.6rem; }
            .delivery-item h4 { font-size: 0.8rem; }
            .delivery-item p { font-size: 0.62rem; }
            
            .cta h2 { font-size: 1.1rem; }
            .cta p { font-size: 0.7rem; }
            .cta .btn { padding: 8px 22px; font-size: 0.68rem; border-radius: 8px; }
            
            .toast { bottom: 16px; right: 16px; padding: 8px 16px; font-size: 0.7rem; border-radius: 8px; }
        }
    </style>
</head>
<body>

<?php include 'includes/navbar.php'; ?>

<!-- ─── BANNER ─── -->
<div class="page-banner">
    <h1>Our Showrooms</h1>
    <p>Visit us or choose your nearest location</p>
</div>

<!-- ─── TABS ─── -->
<div class="tabs-wrap">
    <div class="tabs">
        <button class="tab active" data-city="chennai"><span class="icon">📍</span> Chennai</button>
        <button class="tab" data-city="bangalore"><span class="icon">📍</span> Bangalore</button>
        <button class="tab" data-city="hyderabad"><span class="icon">📍</span> Hyderabad</button>
        <button class="tab" data-city="coimbatore"><span class="icon">📍</span> Coimbatore</button>
        <button class="tab" data-city="delhi"><span class="icon">📍</span> Delhi</button>
    </div>
</div>

<!-- ─── CONTENT ─── -->
<div class="content">
    <div class="header-row">
        <div class="left">
            <span class="marker">✦</span>
            <h2 id="cityTitle">Chennai</h2>
            <span class="sub" id="citySub">Experience Center</span>
        </div>
        <span class="count" id="locationCount">2 locations</span>
    </div>
    
    <div class="grid" id="grid">
        
        <!-- Chennai 1 -->
        <div class="card" data-city="chennai">
            <div class="card-img">
                <img src="https://images.unsplash.com/photo-1567401893414-76b7b1e5a7a5?w=600&h=400&fit=crop" alt="Anna Nagar">
                <div class="overlay"></div>
                <span class="tag gold">✦ Flagship</span>
            </div>
            <div class="card-body">
                <div class="name">VASTRA · Anna Nagar</div>
                <div class="type">Premium Experience Center</div>
                <div class="address">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round">
                        <path d="M21 10c0 7-9 13-9 13s-9-6-9-13a9 9 0 0 1 18 0z"/>
                        <circle cx="12" cy="10" r="3"/>
                    </svg>
                    <span>#123, 2nd Avenue, Anna Nagar, Chennai - 600040</span>
                </div>
                <div class="details">
                    <span class="item">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round">
                            <circle cx="12" cy="12" r="10"/>
                            <polyline points="12 6 12 12 16 14"/>
                        </svg>
                        <span class="val">10AM-7PM</span>
                    </span>
                    <span class="item">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round">
                            <path d="M22 16.92v3a2 2 0 0 1-2.18 2 19.79 19.79 0 0 1-8.63-3.07 19.5 19.5 0 0 1-6-6 19.79 19.79 0 0 1-3.07-8.67A2 2 0 0 1 4.11 2h3a2 2 0 0 1 2 1.72 12.84 12.84 0 0 0 .7 2.81 2 2 0 0 1-.45 2.11L8.09 9.91a16 16 0 0 0 6 6l1.27-1.27a2 2 0 0 1 2.11-.45 12.84 12.84 0 0 0 2.81.7A2 2 0 0 1 22 16.92z"/>
                        </svg>
                        <span class="val">+91 98765 43210</span>
                    </span>
                </div>
                <div class="actions">
                    <button class="btn-primary" onclick="showDirections('Anna Nagar, Chennai')">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                            <polyline points="22 12 18 12 15 21 9 3 6 12 2 12"/>
                        </svg>
                        Directions
                    </button>
                    <a href="<?= url('browse.php') ?>" class="btn-secondary">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                            <path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"/>
                            <circle cx="12" cy="12" r="3"/>
                        </svg>
                        Browse
                    </a>
                </div>
            </div>
        </div>
        
        <!-- Chennai 2 -->
        <div class="card" data-city="chennai">
            <div class="card-img">
                <img src="https://images.unsplash.com/photo-1581578731548-c64695cc6952?w=600&h=400&fit=crop" alt="Adyar">
                <div class="overlay"></div>
                <span class="tag dark">✦ Pickup</span>
            </div>
            <div class="card-body">
                <div class="name">VASTRA · Adyar</div>
                <div class="type">Convenient Pickup Center</div>
                <div class="address">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round">
                        <path d="M21 10c0 7-9 13-9 13s-9-6-9-13a9 9 0 0 1 18 0z"/>
                        <circle cx="12" cy="10" r="3"/>
                    </svg>
                    <span>#45, Sardar Patel Road, Adyar, Chennai - 600020</span>
                </div>
                <div class="details">
                    <span class="item">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round">
                            <circle cx="12" cy="12" r="10"/>
                            <polyline points="12 6 12 12 16 14"/>
                        </svg>
                        <span class="val">11AM-6PM</span>
                    </span>
                    <span class="item">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round">
                            <path d="M22 16.92v3a2 2 0 0 1-2.18 2 19.79 19.79 0 0 1-8.63-3.07 19.5 19.5 0 0 1-6-6 19.79 19.79 0 0 1-3.07-8.67A2 2 0 0 1 4.11 2h3a2 2 0 0 1 2 1.72 12.84 12.84 0 0 0 .7 2.81 2 2 0 0 1-.45 2.11L8.09 9.91a16 16 0 0 0 6 6l1.27-1.27a2 2 0 0 1 2.11-.45 12.84 12.84 0 0 0 2.81.7A2 2 0 0 1 22 16.92z"/>
                        </svg>
                        <span class="val">+91 98765 43211</span>
                    </span>
                </div>
                <div class="actions">
                    <button class="btn-primary" onclick="showDirections('Adyar, Chennai')">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                            <polyline points="22 12 18 12 15 21 9 3 6 12 2 12"/>
                        </svg>
                        Directions
                    </button>
                    <a href="<?= url('browse.php') ?>" class="btn-secondary">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                            <path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"/>
                            <circle cx="12" cy="12" r="3"/>
                        </svg>
                        Browse
                    </a>
                </div>
            </div>
        </div>

        <!-- Bangalore -->
        <div class="card" data-city="bangalore" style="display:none;">
            <div class="card-img">
                <img src="https://images.unsplash.com/photo-1586023492125-27b2c045efd7?w=600&h=400&fit=crop" alt="Indiranagar">
                <div class="overlay"></div>
                <span class="tag gold">✦ Flagship</span>
            </div>
            <div class="card-body">
                <div class="name">VASTRA · Indiranagar</div>
                <div class="type">Premium Experience Center</div>
                <div class="address">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round">
                        <path d="M21 10c0 7-9 13-9 13s-9-6-9-13a9 9 0 0 1 18 0z"/>
                        <circle cx="12" cy="10" r="3"/>
                    </svg>
                    <span>#78, 100 Feet Road, Indiranagar, Bangalore - 560038</span>
                </div>
                <div class="details">
                    <span class="item">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round">
                            <circle cx="12" cy="12" r="10"/>
                            <polyline points="12 6 12 12 16 14"/>
                        </svg>
                        <span class="val">10:30AM-7:30PM</span>
                    </span>
                    <span class="item">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round">
                            <path d="M22 16.92v3a2 2 0 0 1-2.18 2 19.79 19.79 0 0 1-8.63-3.07 19.5 19.5 0 0 1-6-6 19.79 19.79 0 0 1-3.07-8.67A2 2 0 0 1 4.11 2h3a2 2 0 0 1 2 1.72 12.84 12.84 0 0 0 .7 2.81 2 2 0 0 1-.45 2.11L8.09 9.91a16 16 0 0 0 6 6l1.27-1.27a2 2 0 0 1 2.11-.45 12.84 12.84 0 0 0 2.81.7A2 2 0 0 1 22 16.92z"/>
                        </svg>
                        <span class="val">+91 98765 43220</span>
                    </span>
                </div>
                <div class="actions">
                    <button class="btn-primary" onclick="showDirections('Indiranagar, Bangalore')">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                            <polyline points="22 12 18 12 15 21 9 3 6 12 2 12"/>
                        </svg>
                        Directions
                    </button>
                    <a href="<?= url('browse.php') ?>" class="btn-secondary">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                            <path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"/>
                            <circle cx="12" cy="12" r="3"/>
                        </svg>
                        Browse
                    </a>
                </div>
            </div>
        </div>

        <!-- Hyderabad -->
        <div class="card" data-city="hyderabad" style="display:none;">
            <div class="card-img">
                <img src="https://images.unsplash.com/photo-1566073771259-6a8506099945?w=600&h=400&fit=crop" alt="Banjara Hills">
                <div class="overlay"></div>
                <span class="tag gold">✦ Flagship</span>
            </div>
            <div class="card-body">
                <div class="name">VASTRA · Banjara Hills</div>
                <div class="type">Premium Experience Center</div>
                <div class="address">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round">
                        <path d="M21 10c0 7-9 13-9 13s-9-6-9-13a9 9 0 0 1 18 0z"/>
                        <circle cx="12" cy="10" r="3"/>
                    </svg>
                    <span>#12, Road No. 1, Banjara Hills, Hyderabad - 500034</span>
                </div>
                <div class="details">
                    <span class="item">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round">
                            <circle cx="12" cy="12" r="10"/>
                            <polyline points="12 6 12 12 16 14"/>
                        </svg>
                        <span class="val">10AM-8PM</span>
                    </span>
                    <span class="item">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round">
                            <path d="M22 16.92v3a2 2 0 0 1-2.18 2 19.79 19.79 0 0 1-8.63-3.07 19.5 19.5 0 0 1-6-6 19.79 19.79 0 0 1-3.07-8.67A2 2 0 0 1 4.11 2h3a2 2 0 0 1 2 1.72 12.84 12.84 0 0 0 .7 2.81 2 2 0 0 1-.45 2.11L8.09 9.91a16 16 0 0 0 6 6l1.27-1.27a2 2 0 0 1 2.11-.45 12.84 12.84 0 0 0 2.81.7A2 2 0 0 1 22 16.92z"/>
                        </svg>
                        <span class="val">+91 98765 43230</span>
                    </span>
                </div>
                <div class="actions">
                    <button class="btn-primary" onclick="showDirections('Banjara Hills, Hyderabad')">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                            <polyline points="22 12 18 12 15 21 9 3 6 12 2 12"/>
                        </svg>
                        Directions
                    </button>
                    <a href="<?= url('browse.php') ?>" class="btn-secondary">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                            <path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"/>
                            <circle cx="12" cy="12" r="3"/>
                        </svg>
                        Browse
                    </a>
                </div>
            </div>
        </div>

        <!-- Coimbatore -->
        <div class="card" data-city="coimbatore" style="display:none;">
            <div class="card-img">
                <img src="https://images.unsplash.com/photo-1582735689369-4fe89db7114c?w=600&h=400&fit=crop" alt="RS Puram">
                <div class="overlay"></div>
                <span class="tag dark">✦ Pickup</span>
            </div>
            <div class="card-body">
                <div class="name">VASTRA · RS Puram</div>
                <div class="type">Convenient Pickup Center</div>
                <div class="address">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round">
                        <path d="M21 10c0 7-9 13-9 13s-9-6-9-13a9 9 0 0 1 18 0z"/>
                        <circle cx="12" cy="10" r="3"/>
                    </svg>
                    <span>#34, Cross Cut Road, RS Puram, Coimbatore - 641002</span>
                </div>
                <div class="details">
                    <span class="item">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round">
                            <circle cx="12" cy="12" r="10"/>
                            <polyline points="12 6 12 12 16 14"/>
                        </svg>
                        <span class="val">10:30AM-7PM</span>
                    </span>
                    <span class="item">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round">
                            <path d="M22 16.92v3a2 2 0 0 1-2.18 2 19.79 19.79 0 0 1-8.63-3.07 19.5 19.5 0 0 1-6-6 19.79 19.79 0 0 1-3.07-8.67A2 2 0 0 1 4.11 2h3a2 2 0 0 1 2 1.72 12.84 12.84 0 0 0 .7 2.81 2 2 0 0 1-.45 2.11L8.09 9.91a16 16 0 0 0 6 6l1.27-1.27a2 2 0 0 1 2.11-.45 12.84 12.84 0 0 0 2.81.7A2 2 0 0 1 22 16.92z"/>
                        </svg>
                        <span class="val">+91 98765 43240</span>
                    </span>
                </div>
                <div class="actions">
                    <button class="btn-primary" onclick="showDirections('RS Puram, Coimbatore')">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                            <polyline points="22 12 18 12 15 21 9 3 6 12 2 12"/>
                        </svg>
                        Directions
                    </button>
                    <a href="<?= url('browse.php') ?>" class="btn-secondary">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                            <path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"/>
                            <circle cx="12" cy="12" r="3"/>
                        </svg>
                        Browse
                    </a>
                </div>
            </div>
        </div>

        <!-- Delhi -->
        <div class="card" data-city="delhi" style="display:none;">
            <div class="card-img">
                <img src="https://images.unsplash.com/photo-1582719478250-c89cae4dc85b?w=600&h=400&fit=crop" alt="South Extension">
                <div class="overlay"></div>
                <span class="tag gold">✦ Flagship</span>
            </div>
            <div class="card-body">
                <div class="name">VASTRA · South Extension</div>
                <div class="type">Premium Experience Center</div>
                <div class="address">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round">
                        <path d="M21 10c0 7-9 13-9 13s-9-6-9-13a9 9 0 0 1 18 0z"/>
                        <circle cx="12" cy="10" r="3"/>
                    </svg>
                    <span>#56, South Extension Part II, New Delhi - 110049</span>
                </div>
                <div class="details">
                    <span class="item">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round">
                            <circle cx="12" cy="12" r="10"/>
                            <polyline points="12 6 12 12 16 14"/>
                        </svg>
                        <span class="val">10:30AM-8PM</span>
                    </span>
                    <span class="item">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round">
                            <path d="M22 16.92v3a2 2 0 0 1-2.18 2 19.79 19.79 0 0 1-8.63-3.07 19.5 19.5 0 0 1-6-6 19.79 19.79 0 0 1-3.07-8.67A2 2 0 0 1 4.11 2h3a2 2 0 0 1 2 1.72 12.84 12.84 0 0 0 .7 2.81 2 2 0 0 1-.45 2.11L8.09 9.91a16 16 0 0 0 6 6l1.27-1.27a2 2 0 0 1 2.11-.45 12.84 12.84 0 0 0 2.81.7A2 2 0 0 1 22 16.92z"/>
                        </svg>
                        <span class="val">+91 98765 43250</span>
                    </span>
                </div>
                <div class="actions">
                    <button class="btn-primary" onclick="showDirections('South Extension, Delhi')">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                            <polyline points="22 12 18 12 15 21 9 3 6 12 2 12"/>
                        </svg>
                        Directions
                    </button>
                    <a href="<?= url('browse.php') ?>" class="btn-secondary">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                            <path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"/>
                            <circle cx="12" cy="12" r="3"/>
                        </svg>
                        Browse
                    </a>
                </div>
            </div>
        </div>
        
    </div>
</div>

<!-- ─── DELIVERY ─── -->
<div class="delivery">
    <div class="head">
        <h2>We Deliver Across India</h2>
        <p>Can't visit us? We'll bring the experience to your doorstep</p>
    </div>
    <div class="delivery-grid">
        <div class="delivery-item">
            <span class="icon">📦</span>
            <h4>Free Delivery</h4>
            <p>Complimentary on all rentals</p>
        </div>
        <div class="delivery-item">
            <span class="icon">🔄</span>
            <h4>Easy Returns</h4>
            <p>Free pickup for returns</p>
        </div>
        <div class="delivery-item">
            <span class="icon">📞</span>
            <h4>24/7 Support</h4>
            <p>We're here to help</p>
        </div>
    </div>
</div>

<!-- ─── CTA ─── -->
<div class="cta">
    <h2>Find Your Perfect Saree</h2>
    <p>Explore our curated collection</p>
    <a href="<?= url('browse.php') ?>" class="btn">Browse Collection →</a>
</div>

<?php include 'includes/footer.php'; ?>

<!-- ─── TOAST ─── -->
<div class="toast" id="toast"></div>

<script>
const tabs = document.querySelectorAll('.tab');
const cards = document.querySelectorAll('.card');
const cityTitle = document.getElementById('cityTitle');
const citySub = document.getElementById('citySub');
const locationCount = document.getElementById('locationCount');

const cityNames = {
    chennai: 'Chennai',
    bangalore: 'Bangalore',
    hyderabad: 'Hyderabad',
    coimbatore: 'Coimbatore',
    delhi: 'Delhi'
};

tabs.forEach(tab => {
    tab.addEventListener('click', () => {
        tabs.forEach(t => t.classList.remove('active'));
        tab.classList.add('active');
        
        const city = tab.dataset.city;
        cityTitle.textContent = cityNames[city] || city;
        citySub.textContent = ['chennai','bangalore','hyderabad','delhi'].includes(city) 
            ? 'Experience Center' 
            : 'Pickup Center';
        
        let visible = 0;
        cards.forEach(card => {
            if (card.dataset.city === city) {
                card.style.display = 'block';
                visible++;
            } else {
                card.style.display = 'none';
            }
        });
        
        locationCount.textContent = visible + ' location' + (visible > 1 ? 's' : '');
    });
});

function showDirections(location) {
    window.open(`https://www.google.com/maps/search/?api=1&query=${encodeURIComponent(location)}`, '_blank');
    showToast('Opening directions to ' + location);
}

function showToast(msg) {
    const el = document.getElementById('toast');
    if (!el) return;
    el.textContent = msg;
    el.style.display = 'block';
    clearTimeout(el._t);
    el._t = setTimeout(() => { el.style.display = 'none'; }, 2800);
}
</script>

</body>
</html>