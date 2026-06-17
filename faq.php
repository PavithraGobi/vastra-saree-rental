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
    <title>FAQ — VASTRA™</title>
    <link rel="icon" type="image/svg+xml" href="/vastra/assets/favicon.svg">
    <link href="https://fonts.googleapis.com/css2?family=Playfair+Display:wght@400;500;600;700&family=DM+Sans:wght@300;400;500;600;700&display=swap" rel="stylesheet">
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
        .banner {
            background: linear-gradient(135deg, #1a0a0e, #3E1F1F);
            padding: 60px 24px;
            text-align: center;
        }
        .banner h1 {
            font-family: 'Playfair Display', serif;
            font-size: 36px;
            font-weight: 500;
            color: #fff;
            margin-bottom: 8px;
        }
        .banner p {
            color: rgba(255,255,255,0.6);
            font-size: 14px;
        }
        
        /* FAQ Container */
        .faq-container {
            max-width: 800px;
            margin: 0 auto;
            padding: 60px 24px;
        }
        
        /* FAQ Item */
        .faq-item {
            background: #fff;
            margin-bottom: 16px;
            border-radius: 12px;
            border: 1px solid #eee;
            overflow: hidden;
            transition: all 0.2s;
        }
        .faq-item:hover {
            border-color: #C9A84C;
        }
        
        /* Question */
        .faq-question {
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding: 18px 20px;
            cursor: pointer;
            background: #fff;
        }
        .faq-question h3 {
            font-size: 15px;
            font-weight: 600;
            color: #1a1a1a;
            margin: 0;
        }
        .faq-icon {
            font-size: 18px;
            color: #C9A84C;
            font-weight: 400;
            transition: transform 0.2s;
        }
        
        /* Answer */
        .faq-answer {
            display: none;
            padding: 0 20px 20px 20px;
            background: #fff;
            border-top: 1px solid #f5f5f5;
        }
        .faq-answer p {
            color: #666;
            font-size: 13px;
            line-height: 1.7;
            margin: 0;
        }
        
        /* Open state */
        .faq-item.open {
            border-color: #C9A84C;
        }
        .faq-item.open .faq-answer {
            display: block;
        }
        
        /* CTA */
        .cta {
            text-align: center;
            margin-top: 48px;
            padding: 40px;
            background: #fafafa;
            border-radius: 16px;
            border: 1px solid #eee;
        }
        .cta p {
            font-family: 'Playfair Display', serif;
            font-size: 18px;
            color: #1a1a1a;
            margin-bottom: 16px;
        }
        .btn {
            background: #C9A84C;
            color: #1a1a1a;
            padding: 10px 28px;
            border-radius: 40px;
            text-decoration: none;
            font-weight: 600;
            font-size: 13px;
            display: inline-block;
            transition: all 0.2s;
        }
        .btn:hover {
            background: #d4b85c;
            transform: translateY(-2px);
        }
        
        @media (max-width: 600px) {
            .banner h1 { font-size: 28px; }
            .faq-question { padding: 14px 16px; }
            .faq-question h3 { font-size: 13px; }
            .faq-answer { padding: 0 16px 16px 16px; }
        }
    </style>
</head>
<body>

<?php include 'includes/navbar.php'; ?>

<div class="banner">
    <h1>Frequently Asked Questions</h1>
    <p>Everything you need to know</p>
</div>

<div class="faq-container">
    
    <div class="faq-item open">
        <div class="faq-question" onclick="toggleFaq(this)">
            <h3>How does the rental process work?</h3>
            <span class="faq-icon">−</span>
        </div>
        <div class="faq-answer">
            <p>Browse → Select saree → Choose dates → Pay rental + deposit → We deliver → Wear → Return → Deposit refunded in 48 hours.</p>
        </div>
    </div>
    
    <div class="faq-item">
        <div class="faq-question" onclick="toggleFaq(this)">
            <h3>Is the deposit refundable?</h3>
            <span class="faq-icon">+</span>
        </div>
        <div class="faq-answer">
            <p>Yes! 100% refundable. Deposit returned within 48 hours after safe return of the saree.</p>
        </div>
    </div>
    
    <div class="faq-item">
        <div class="faq-question" onclick="toggleFaq(this)">
            <h3>What if the saree gets damaged?</h3>
            <span class="faq-icon">+</span>
        </div>
        <div class="faq-answer">
            <p>Minor wear is acceptable. Major damage may deduct from deposit based on repair cost.</p>
        </div>
    </div>
    
    <div class="faq-item">
        <div class="faq-question" onclick="toggleFaq(this)">
            <h3>How is delivery handled?</h3>
            <span class="faq-icon">+</span>
        </div>
        <div class="faq-answer">
            <p>Free delivery across India. Saree delivered 2 days before rental date. Free return pickup.</p>
        </div>
    </div>
    
    <div class="faq-item">
        <div class="faq-question" onclick="toggleFaq(this)">
            <h3>Can I cancel my booking?</h3>
            <span class="faq-icon">+</span>
        </div>
        <div class="faq-answer">
            <p>7+ days before pickup → full refund. 3-7 days → 50% refund. Less than 3 days → no refund. Deposit always refundable.</p>
        </div>
    </div>
    
    <div class="faq-item">
        <div class="faq-question" onclick="toggleFaq(this)">
            <h3>What payment methods are accepted?</h3>
            <span class="faq-icon">+</span>
        </div>
        <div class="faq-answer">
            <p>UPI (GPay, PhonePe, Paytm), Credit/Debit Cards, Cash on Delivery.</p>
        </div>
    </div>
    
    <div class="faq-item">
        <div class="faq-question" onclick="toggleFaq(this)">
            <h3>How is the saree cleaned?</h3>
            <span class="faq-icon">+</span>
        </div>
        <div class="faq-answer">
            <p>Professionally dry-cleaned and inspected before and after each rental.</p>
        </div>
    </div>
    
    <div class="faq-item">
        <div class="faq-question" onclick="toggleFaq(this)">
            <h3>Can I extend my rental period?</h3>
            <span class="faq-icon">+</span>
        </div>
        <div class="faq-answer">
            <p>Yes! Contact us before return date. Extension subject to availability.</p>
        </div>
    </div>
    
    <div class="cta">
        <p>Still have questions?</p>
        <a href="/vastra/contact.php" class="btn">Contact Us →</a>
    </div>
</div>

<?php include 'includes/footer.php'; ?>

<script>
function toggleFaq(element) {
    const item = element.closest('.faq-item');
    const isOpen = item.classList.contains('open');
    const icon = element.querySelector('.faq-icon');
    
    // Close all other FAQs
    document.querySelectorAll('.faq-item').forEach(faq => {
        if (faq !== item) {
            faq.classList.remove('open');
            const otherIcon = faq.querySelector('.faq-icon');
            if (otherIcon) otherIcon.textContent = '+';
        }
    });
    
    // Toggle current
    if (isOpen) {
        item.classList.remove('open');
        icon.textContent = '+';
    } else {
        item.classList.add('open');
        icon.textContent = '−';
    }
}
</script>

</body>
</html>