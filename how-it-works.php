<?php
require_once 'config/db.php';
require_once 'includes/auth.php';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>How It Works — VASTRA™</title>
    <link rel="icon" type="image/svg+xml" href="/vastra/assets/favicon.svg">
    <link href="https://fonts.googleapis.com/css2?family=Playfair+Display:ital,wght@0,400;0,500;0,600;0,700;1,400&family=DM+Sans:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="/vastra/css/style.css">
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }
        
        body {
            font-family: 'DM Sans', sans-serif;
            background: #fff;
        }
        
        /* Banner */
        .page-banner {
            background: linear-gradient(135deg, #1a0a0e, #3E1F1F);
            padding: 60px 5%;
            text-align: center;
        }
        .page-banner h1 {
            font-family: 'Playfair Display', serif;
            font-size: 36px;
            font-weight: 500;
            color: #fff;
            margin-bottom: 12px;
        }
        .page-banner p {
            color: rgba(255,255,255,0.6);
            font-size: 14px;
            max-width: 500px;
            margin: 0 auto;
        }
        
        /* Steps */
        .steps-section {
            padding: 60px 5%;
            max-width: 1000px;
            margin: 0 auto;
        }
        .step {
            display: flex;
            gap: 40px;
            margin-bottom: 48px;
            align-items: center;
        }
        .step:nth-child(even) {
            flex-direction: row-reverse;
        }
        .step-number {
            width: 100px;
            height: 100px;
            background: linear-gradient(135deg, #6B1F2A, #C9A84C);
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            font-family: 'Playfair Display', serif;
            font-size: 32px;
            font-weight: 700;
            color: #fff;
            flex-shrink: 0;
        }
        .step-content {
            flex: 1;
        }
        .step-content h2 {
            font-family: 'Playfair Display', serif;
            font-size: 24px;
            color: #1A1A1A;
            margin-bottom: 12px;
        }
        .step-content p {
            color: #666;
            line-height: 1.6;
            font-size: 14px;
            margin-bottom: 16px;
        }
        .step-features {
            display: flex;
            gap: 12px;
            flex-wrap: wrap;
        }
        .step-feature {
            background: #F5F5F5;
            padding: 6px 14px;
            border-radius: 30px;
            font-size: 12px;
            color: #6B1F2A;
        }
        
        /* Why Choose */
        .why-section {
            background: linear-gradient(135deg, #1a0a0e, #3E1F1F);
            padding: 60px 5%;
            text-align: center;
        }
        .why-section h2 {
            font-family: 'Playfair Display', serif;
            font-size: 28px;
            color: #C9A84C;
            margin-bottom: 12px;
        }
        .why-section p {
            color: rgba(255,255,255,0.5);
            font-size: 14px;
            margin-bottom: 40px;
        }
        .why-grid {
            display: grid;
            grid-template-columns: repeat(3, 1fr);
            gap: 30px;
            max-width: 900px;
            margin: 0 auto;
        }
        .why-card {
            background: rgba(255,255,255,0.04);
            border: 1px solid rgba(201,168,76,0.15);
            border-radius: 16px;
            padding: 32px 20px;
        }
        .why-icon {
            font-size: 40px;
            margin-bottom: 16px;
        }
        .why-card h3 {
            font-family: 'Playfair Display', serif;
            font-size: 18px;
            color: #C9A84C;
            margin-bottom: 10px;
        }
        .why-card p {
            font-size: 13px;
            color: rgba(255,255,255,0.6);
            margin: 0;
        }
        
        /* FAQ */
        .faq-section {
            padding: 60px 5%;
            background: #FAFAFA;
        }
        .faq-section h2 {
            font-family: 'Playfair Display', serif;
            font-size: 28px;
            text-align: center;
            color: #1A1A1A;
            margin-bottom: 8px;
        }
        .faq-section .sub {
            text-align: center;
            color: #888;
            font-size: 14px;
            margin-bottom: 40px;
        }
        .faq-grid {
            max-width: 700px;
            margin: 0 auto;
        }
        .faq-item {
            background: #fff;
            border: 1px solid #EAEAEA;
            border-radius: 12px;
            margin-bottom: 12px;
            overflow: hidden;
        }
        .faq-question {
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding: 16px 20px;
            cursor: pointer;
            font-weight: 500;
            color: #333;
        }
        .faq-question:hover {
            background: #F5F5F5;
        }
        .faq-icon {
            font-size: 18px;
            color: #C9A84C;
        }
        .faq-answer {
            display: none;
            padding: 0 20px 20px;
            color: #666;
            font-size: 13px;
            line-height: 1.6;
            border-top: 1px solid #EAEAEA;
        }
        
        /* CTA */
        .cta-section {
            background: linear-gradient(135deg, #1a0a0e, #3E1F1F);
            padding: 60px 5%;
            text-align: center;
        }
        .cta-section h2 {
            font-family: 'Playfair Display', serif;
            font-size: 28px;
            color: #fff;
            margin-bottom: 12px;
        }
        .cta-section p {
            color: rgba(255,255,255,0.6);
            font-size: 14px;
            margin-bottom: 24px;
        }
        .cta-buttons {
            display: flex;
            gap: 16px;
            justify-content: center;
            flex-wrap: wrap;
        }
        .btn-primary {
            background: #C9A84C;
            color: #1A1A1A;
            padding: 12px 28px;
            border-radius: 40px;
            text-decoration: none;
            font-weight: 600;
            font-size: 13px;
        }
        .btn-primary:hover {
            background: #D4B85C;
        }
        .btn-secondary {
            border: 1px solid rgba(255,255,255,0.3);
            color: #fff;
            padding: 12px 28px;
            border-radius: 40px;
            text-decoration: none;
            font-weight: 500;
            font-size: 13px;
        }
        .btn-secondary:hover {
            border-color: #C9A84C;
            color: #C9A84C;
        }
        
        @media (max-width: 768px) {
            .step {
                flex-direction: column !important;
                text-align: center;
                gap: 20px;
            }
            .step-number {
                width: 80px;
                height: 80px;
                font-size: 28px;
            }
            .step-content h2 {
                font-size: 20px;
            }
            .step-features {
                justify-content: center;
            }
            .why-grid {
                grid-template-columns: 1fr;
                gap: 16px;
            }
        }
    </style>
</head>
<body>

<?php include 'includes/navbar.php'; ?>

<!-- Banner -->
<section class="page-banner">
    <h1>How It Works</h1>
    <p>Rent your dream saree in 4 simple steps</p>
</section>

<!-- Steps -->
<section class="steps-section">
    <div class="step">
        <div class="step-number">1</div>
        <div class="step-content">
            <h2>🔍 Browse Collection</h2>
            <p>Explore 500+ premium sarees. Filter by occasion, fabric, color, or budget to find your perfect match.</p>
            <div class="step-features">
                <span class="step-feature">Filter by Occasion</span>
                <span class="step-feature">Filter by Fabric</span>
                <span class="step-feature">Save to Wishlist</span>
            </div>
        </div>
    </div>
    
    <div class="step">
        <div class="step-number">2</div>
        <div class="step-content">
            <h2>📅 Select Dates</h2>
            <p>Choose pickup and return dates. Real-time availability and instant price calculation.</p>
            <div class="step-features">
                <span class="step-feature">Real-time Availability</span>
                <span class="step-feature">Instant Price Calc</span>
            </div>
        </div>
    </div>
    
    <div class="step">
        <div class="step-number">3</div>
        <div class="step-content">
            <h2>💳 Book & Pay</h2>
            <p>Pay rental + refundable deposit. UPI, Cards, COD accepted. 100% secure payment.</p>
            <div class="step-features">
                <span class="step-feature">UPI / GPay</span>
                <span class="step-feature">Cards / COD</span>
                <span class="step-feature">100% Secure</span>
            </div>
        </div>
    </div>
    
    <div class="step">
        <div class="step-number">4</div>
        <div class="step-content">
            <h2>🔄 Return</h2>
            <p>Free delivery & return pickup. Deposit refunded within 48 hours after safe return.</p>
            <div class="step-features">
                <span class="step-feature">Free Delivery</span>
                <span class="step-feature">Free Return Pickup</span>
                <span class="step-feature">48hrs Refund</span>
            </div>
        </div>
    </div>
</section>

<!-- Why VASTRA -->
<section class="why-section">
    <h2>Why VASTRA?</h2>
    <p>More than a rental — an experience</p>
    <div class="why-grid">
        <div class="why-card">
            <div class="why-icon">💰</div>
            <h3>Save Up to 90%</h3>
            <p>Wear a ₹30,000 saree for just ₹999</p>
        </div>
        <div class="why-card">
            <div class="why-icon">✨</div>
            <h3>Premium Quality</h3>
            <p>Dry-cleaned & inspected before every rental</p>
        </div>
        <div class="why-card">
            <div class="why-icon">🔒</div>
            <h3>100% Refundable Deposit</h3>
            <p>Deposit refunded within 48 hours</p>
        </div>
    </div>
</section>

<!-- FAQ -->
<section class="faq-section">
    <h2>FAQs</h2>
    <p class="sub">Everything you need to know</p>
    <div class="faq-grid">
        <div class="faq-item">
            <div class="faq-question">
                <span>How does the rental process work?</span>
                <span class="faq-icon">+</span>
            </div>
            <div class="faq-answer">Browse → Select saree → Choose dates → Pay → We deliver → Wear → Return → Deposit refunded</div>
        </div>
        <div class="faq-item">
            <div class="faq-question">
                <span>Is the deposit refundable?</span>
                <span class="faq-icon">+</span>
            </div>
            <div class="faq-answer">Yes! 100% refundable within 48 hours after safe return in good condition.</div>
        </div>
        <div class="faq-item">
            <div class="faq-question">
                <span>What if the saree gets damaged?</span>
                <span class="faq-icon">+</span>
            </div>
            <div class="faq-answer">Minor wear is acceptable. Major damage may deduct from deposit based on repair cost.</div>
        </div>
        <div class="faq-item">
            <div class="faq-question">
                <span>How is delivery handled?</span>
                <span class="faq-icon">+</span>
            </div>
            <div class="faq-answer">Free delivery across India. Return pickup arranged at your convenience.</div>
        </div>
        <div class="faq-item">
            <div class="faq-question">
                <span>Can I cancel my booking?</span>
                <span class="faq-icon">+</span>
            </div>
            <div class="faq-answer">7+ days before pickup → full refund. 3-7 days → 50%. Less than 3 days → no refund.</div>
        </div>
    </div>
</section>

<!-- CTA -->
<section class="cta-section">
    <h2>Ready to Rent?</h2>
    <p>Start your rental journey today</p>
    <div class="cta-buttons">
        <a href="/vastra/browse.php" class="btn-primary">Browse Collection →</a>
        <a href="/vastra/contact.php" class="btn-secondary">Contact Us</a>
    </div>
</section>

<?php include 'includes/footer.php'; ?>

<script>
document.querySelectorAll('.faq-question').forEach(q => {
    q.addEventListener('click', () => {
        const answer = q.nextElementSibling;
        const icon = q.querySelector('.faq-icon');
        if (answer.style.display === 'none' || !answer.style.display) {
            answer.style.display = 'block';
            icon.textContent = '−';
        } else {
            answer.style.display = 'none';
            icon.textContent = '+';
        }
    });
});
</script>

</body>
</html>