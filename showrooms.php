<?php
require_once 'config/db.php';
require_once 'includes/auth.php';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Pickup Points — VASTRA™</title>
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
        
        .city-tabs {
            display: flex;
            justify-content: center;
            flex-wrap: wrap;
            gap: 10px;
            margin-top: 40px;
        }
        .city-tab {
            padding: 10px 24px;
            background: #fff;
            border: 1px solid #EAEAEA;
            border-radius: 40px;
            font-size: 13px;
            font-weight: 500;
            color: #666;
            cursor: pointer;
            transition: all 0.2s;
        }
        .city-tab:hover, .city-tab.active {
            background: #6B1F2A;
            border-color: #6B1F2A;
            color: #fff;
        }
        
        .pickup-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(320px, 1fr));
            gap: 24px;
            max-width: 1100px;
            margin: 40px auto;
            padding: 0 5%;
        }
        
        .pickup-card {
            background: #fff;
            border: 1px solid #EAEAEA;
            border-radius: 16px;
            overflow: hidden;
            transition: all 0.2s;
        }
        .pickup-card:hover {
            transform: translateY(-4px);
            border-color: #C9A84C;
        }
        .pickup-image {
            height: 160px;
            background: #F5F5F5;
            overflow: hidden;
        }
        .pickup-image img {
            width: 100%;
            height: 100%;
            object-fit: cover;
        }
        .pickup-info {
            padding: 20px;
        }
        .badge {
            display: inline-block;
            background: #C9A84C;
            color: #1A1A1A;
            font-size: 10px;
            font-weight: 600;
            padding: 4px 10px;
            border-radius: 20px;
            margin-bottom: 10px;
        }
        .pickup-name {
            font-size: 18px;
            font-weight: 600;
            margin-bottom: 8px;
        }
        .pickup-address {
            font-size: 12px;
            color: #666;
            line-height: 1.5;
            margin-bottom: 12px;
        }
        .pickup-details {
            border-top: 1px solid #F0F0F0;
            padding-top: 12px;
            margin-top: 8px;
        }
        .pickup-detail {
            display: flex;
            align-items: center;
            gap: 8px;
            font-size: 12px;
            color: #666;
            margin-bottom: 6px;
        }
        .btn-pickup {
            display: block;
            text-align: center;
            background: #6B1F2A;
            color: #fff;
            padding: 10px;
            border-radius: 40px;
            text-decoration: none;
            font-size: 12px;
            font-weight: 500;
            margin-top: 16px;
        }
        .btn-pickup:hover {
            background: #4A1520;
        }
        
        .delivery-section {
            background: #FAFAFA;
            padding: 48px 5%;
            text-align: center;
        }
        .delivery-grid {
            display: grid;
            grid-template-columns: repeat(3, 1fr);
            gap: 30px;
            max-width: 900px;
            margin: 30px auto 0;
        }
        .delivery-card {
            background: #fff;
            border: 1px solid #EAEAEA;
            border-radius: 16px;
            padding: 24px;
        }
        .delivery-icon {
            font-size: 32px;
            margin-bottom: 12px;
        }
        .delivery-card h3 {
            font-size: 16px;
            font-weight: 600;
            margin-bottom: 6px;
        }
        .delivery-card p {
            font-size: 12px;
            color: #888;
        }
        
        .cta-section {
            text-align: center;
            padding: 48px 5%;
        }
        
        @media (max-width: 768px) {
            .delivery-grid {
                grid-template-columns: 1fr;
                gap: 16px;
            }
            .pickup-grid {
                grid-template-columns: 1fr;
            }
            .city-tab {
                padding: 6px 16px;
                font-size: 12px;
            }
        }
    </style>
</head>
<body>

<?php include 'includes/navbar.php'; ?>

<div class="page-banner">
    <h1>📍 Pickup Points</h1>
    <p>Visit us or choose your nearest location</p>
</div>

<div class="city-tabs">
    <div class="city-tab active" data-city="chennai">Chennai</div>
    <div class="city-tab" data-city="bangalore">Bangalore</div>
    <div class="city-tab" data-city="hyderabad">Hyderabad</div>
    <div class="city-tab" data-city="coimbatore">Coimbatore</div>
</div>

<div class="pickup-grid" id="pickupGrid">
    <!-- Chennai -->
    <div class="pickup-card" data-city="chennai">
        <div class="pickup-image"><img src="https://placehold.co/600x400/6B1F2A/C9A84C?text=VASTRA" alt="Anna Nagar"></div>
        <div class="pickup-info">
            <span class="badge">⭐ Main Center</span>
            <div class="pickup-name">VASTRA - Anna Nagar</div>
            <div class="pickup-address">#123, 2nd Avenue, Anna Nagar, Chennai - 600040</div>
            <div class="pickup-details">
                <div class="pickup-detail">🕐 Mon-Sat: 10AM - 7PM</div>
                <div class="pickup-detail">📞 +91 98765 43210</div>
            </div>
            <a href="#" class="btn-pickup" onclick="showDirections('Anna Nagar, Chennai')">Get Directions →</a>
        </div>
    </div>
    
    <div class="pickup-card" data-city="chennai">
        <div class="pickup-image"><img src="https://placehold.co/600x400/6B1F2A/C9A84C?text=VASTRA" alt="Adyar"></div>
        <div class="pickup-info">
            <span class="badge">📦 Pickup Point</span>
            <div class="pickup-name">VASTRA - Adyar</div>
            <div class="pickup-address">#45, Sardar Patel Road, Adyar, Chennai - 600020</div>
            <div class="pickup-details">
                <div class="pickup-detail">🕐 Mon-Sat: 11AM - 6PM</div>
                <div class="pickup-detail">📞 +91 98765 43211</div>
            </div>
            <a href="#" class="btn-pickup" onclick="showDirections('Adyar, Chennai')">Get Directions →</a>
        </div>
    </div>

    <!-- Bangalore -->
    <div class="pickup-card" data-city="bangalore" style="display:none;">
        <div class="pickup-image"><img src="https://placehold.co/600x400/6B1F2A/C9A84C?text=VASTRA" alt="Indiranagar"></div>
        <div class="pickup-info">
            <span class="badge">⭐ Main Center</span>
            <div class="pickup-name">VASTRA - Indiranagar</div>
            <div class="pickup-address">#78, 100 Feet Road, Indiranagar, Bangalore - 560038</div>
            <div class="pickup-details">
                <div class="pickup-detail">🕐 Mon-Sat: 10:30AM - 7:30PM</div>
                <div class="pickup-detail">📞 +91 98765 43220</div>
            </div>
            <a href="#" class="btn-pickup" onclick="showDirections('Indiranagar, Bangalore')">Get Directions →</a>
        </div>
    </div>

    <!-- Hyderabad -->
    <div class="pickup-card" data-city="hyderabad" style="display:none;">
        <div class="pickup-image"><img src="https://placehold.co/600x400/6B1F2A/C9A84C?text=VASTRA" alt="Banjara Hills"></div>
        <div class="pickup-info">
            <span class="badge">⭐ Main Center</span>
            <div class="pickup-name">VASTRA - Banjara Hills</div>
            <div class="pickup-address">#12, Road No. 1, Banjara Hills, Hyderabad - 500034</div>
            <div class="pickup-details">
                <div class="pickup-detail">🕐 Mon-Sat: 10AM - 8PM</div>
                <div class="pickup-detail">📞 +91 98765 43230</div>
            </div>
            <a href="#" class="btn-pickup" onclick="showDirections('Banjara Hills, Hyderabad')">Get Directions →</a>
        </div>
    </div>

    <!-- Coimbatore -->
    <div class="pickup-card" data-city="coimbatore" style="display:none;">
        <div class="pickup-image"><img src="https://placehold.co/600x400/6B1F2A/C9A84C?text=VASTRA" alt="RS Puram"></div>
        <div class="pickup-info">
            <span class="badge">📦 Pickup Point</span>
            <div class="pickup-name">VASTRA - RS Puram</div>
            <div class="pickup-address">#34, Cross Cut Road, RS Puram, Coimbatore - 641002</div>
            <div class="pickup-details">
                <div class="pickup-detail">🕐 Mon-Sat: 10:30AM - 7PM</div>
                <div class="pickup-detail">📞 +91 98765 43240</div>
            </div>
            <a href="#" class="btn-pickup" onclick="showDirections('RS Puram, Coimbatore')">Get Directions →</a>
        </div>
    </div>
</div>

<!-- Delivery Info -->
<div class="delivery-section">
    <h2 style="font-family: 'Playfair Display', serif; font-size: 24px;">🚚 We Deliver Across India</h2>
    <p style="color: #888; margin-top: 8px;">Can't visit us? We'll deliver to your doorstep</p>
    <div class="delivery-grid">
        <div class="delivery-card"><div class="delivery-icon">📦</div><h3>Free Delivery</h3><p>Free delivery on all rentals</p></div>
        <div class="delivery-card"><div class="delivery-icon">🔄</div><h3>Easy Returns</h3><p>Free return pickup</p></div>
        <div class="delivery-card"><div class="delivery-icon">📞</div><h3>24/7 Support</h3><p>We're here to help</p></div>
    </div>
</div>

<!-- CTA -->
<div class="cta-section">
    <a href="/vastra/browse.php" class="btn-pickup" style="display: inline-block; background: #C9A84C; color: #1A1A1A; padding: 12px 28px;">Browse Collection →</a>
</div>

<?php include 'includes/footer.php'; ?>

<script>
const tabs = document.querySelectorAll('.city-tab');
const cards = document.querySelectorAll('.pickup-card');

tabs.forEach(tab => {
    tab.addEventListener('click', () => {
        tabs.forEach(t => t.classList.remove('active'));
        tab.classList.add('active');
        const city = tab.getAttribute('data-city');
        cards.forEach(card => {
            card.style.display = card.getAttribute('data-city') === city ? 'block' : 'none';
        });
    });
});

function showDirections(location) {
    window.open(`https://www.google.com/maps/search/?api=1&query=${encodeURIComponent(location)}`, '_blank');
}
</script>

</body>
</html>