<?php
require_once 'config/db.php';
require_once 'includes/auth.php';

$page_title = 'Terms & Conditions — VASTRA™';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Terms & Conditions — VASTRA™</title>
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
        
        .terms-page {
            max-width: 900px;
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
        .terms-header {
            margin-bottom: 32px;
            padding-bottom: 24px;
            border-bottom: 2px solid #E8E2DA;
        }
        .terms-header h1 {
            font-family: 'Playfair Display', serif;
            font-size: 32px;
            font-weight: 600;
            color: #3E1F1F;
            letter-spacing: -0.5px;
        }
        .terms-header .last-updated {
            font-size: 13px;
            color: #8A7A6A;
            margin-top: 4px;
        }
        .terms-header .last-updated strong {
            color: #6B1F2A;
        }
        
        /* ── Terms Content ── */
        .terms-content {
            background: #FFFFFF;
            border-radius: 8px;
            padding: 40px 48px;
            border: 1px solid #E8E2DA;
        }
        
        .terms-content h2 {
            font-family: 'Playfair Display', serif;
            font-size: 20px;
            color: #3E1F1F;
            margin-top: 32px;
            margin-bottom: 12px;
        }
        .terms-content h2:first-of-type {
            margin-top: 0;
        }
        
        .terms-content p {
            font-size: 14px;
            line-height: 1.8;
            color: #4A3A2A;
            margin-bottom: 16px;
        }
        
        .terms-content ul {
            margin: 12px 0 20px 24px;
        }
        .terms-content ul li {
            font-size: 14px;
            line-height: 1.8;
            color: #4A3A2A;
            margin-bottom: 8px;
        }
        .terms-content ul li strong {
            color: #3E1F1F;
        }
        
        .terms-content .highlight-box {
            background: #FAF6F0;
            border-left: 4px solid #C9A84C;
            padding: 16px 20px;
            margin: 20px 0;
            border-radius: 4px;
        }
        .terms-content .highlight-box p {
            margin-bottom: 0;
            color: #4A3A2A;
        }
        .terms-content .highlight-box strong {
            color: #6B1F2A;
        }
        
        .terms-content .divider {
            border: none;
            border-top: 1px solid #EDE5DB;
            margin: 32px 0;
        }
        
        /* ── Contact Section ── */
        .terms-contact {
            background: #F5F0EA;
            border-radius: 8px;
            padding: 24px 28px;
            margin-top: 32px;
            border: 1px solid #E8E2DA;
        }
        .terms-contact h3 {
            font-family: 'Playfair Display', serif;
            font-size: 18px;
            color: #3E1F1F;
            margin-bottom: 8px;
        }
        .terms-contact p {
            font-size: 14px;
            line-height: 1.8;
            color: #4A3A2A;
        }
        .terms-contact a {
            color: #6B1F2A;
            text-decoration: none;
            font-weight: 600;
        }
        .terms-contact a:hover {
            color: #C9A84C;
            text-decoration: underline;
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
        @media (max-width: 768px) {
            .terms-page {
                padding: 24px 16px 48px;
            }
            .terms-header h1 {
                font-size: 26px;
            }
            .terms-content {
                padding: 28px 20px;
            }
            .terms-content h2 {
                font-size: 18px;
            }
        }
        
        @media (max-width: 480px) {
            .terms-page {
                padding: 16px 12px 32px;
            }
            .breadcrumb {
                font-size: 12px;
            }
            .terms-header h1 {
                font-size: 22px;
            }
            .terms-content {
                padding: 20px 16px;
            }
            .terms-content h2 {
                font-size: 16px;
                margin-top: 24px;
            }
            .terms-content p,
            .terms-content ul li {
                font-size: 13px;
            }
            .terms-content ul {
                margin-left: 16px;
            }
            .terms-contact {
                padding: 18px 16px;
            }
        }
        
        @media print {
            .breadcrumb,
            .back-top {
                display: none !important;
            }
            .terms-content {
                border: none;
                padding: 0;
            }
            .terms-page {
                padding: 20px;
            }
        }
    </style>
</head>
<body>

<?php include 'includes/navbar.php'; ?>

<div class="terms-page">

    <!-- Breadcrumb -->
    <div class="breadcrumb">
        <a href="<?= url("index.php") ?>">Home</a>
        <span>›</span>
        <span>Terms & Conditions</span>
    </div>

    <!-- Header -->
    <div class="terms-header">
        <h1>Terms &amp; Conditions</h1>
        <div class="last-updated">Last Updated: <strong>January 1, 2025</strong></div>
    </div>

    <!-- Content -->
    <div class="terms-content">
        
        <p>Welcome to <strong>VASTRA™</strong>. By using our platform, you agree to comply with and be bound by the following terms and conditions. Please read them carefully before using our services.</p>

        <hr class="divider">

        <h2>1. Acceptance of Terms</h2>
        <p>By accessing or using the VASTRA™ website, mobile application, or any related services, you agree to be bound by these Terms & Conditions. If you do not agree with any part of these terms, you may not use our platform.</p>

        <h2>2. Rental Agreement</h2>
        <p>When you rent a saree through VASTRA™, you enter into a rental agreement with us. The key terms of this agreement include:</p>
        <ul>
            <li><strong>Rental Period:</strong> The duration for which you rent the saree, as selected during checkout.</li>
            <li><strong>Rental Fee:</strong> The amount payable for the rental period, calculated based on the per-day rate.</li>
            <li><strong>Security Deposit:</strong> A refundable deposit held against damage or loss, returned after inspection.</li>
            <li><strong>Return Policy:</strong> Sarees must be returned by the specified return date. Late returns may incur additional charges.</li>
        </ul>

        <div class="highlight-box">
            <p><strong>📋 Please Note:</strong> All rentals are subject to availability. We reserve the right to cancel or modify any booking at our discretion.</p>
        </div>

        <h2>3. User Accounts</h2>
        <p>To access certain features, you must create an account. You are responsible for:</p>
        <ul>
            <li>Maintaining the confidentiality of your account credentials.</li>
            <li>All activities that occur under your account.</li>
            <li>Notifying us immediately of any unauthorized use of your account.</li>
        </ul>

        <h2>4. Payments & Fees</h2>
        <p>All payments are processed securely through our payment partners. By making a payment, you agree to:</p>
        <ul>
            <li>Pay the full rental fee and security deposit at the time of booking.</li>
            <li>Authorize us to charge your payment method for any additional fees (e.g., late returns, damage).</li>
            <li>Provide accurate and complete payment information.</li>
        </ul>

        <h2>5. Cancellations & Refunds</h2>
        <p>Our cancellation and refund policy is designed to be fair to both our customers and our business:</p>
        <ul>
            <li><strong>Free Cancellation:</strong> Up to 48 hours before the rental start date.</li>
            <li><strong>Partial Refund:</strong> Cancellations within 48 hours incur a 25% cancellation fee.</li>
            <li><strong>No Show:</strong> No refund for cancellations on the day of rental or no-shows.</li>
            <li><strong>Deposit Refund:</strong> Security deposits are refunded within 48 hours after the saree is returned and inspected.</li>
        </ul>

        <div class="highlight-box">
            <p><strong>💳 Refund Processing:</strong> Refunds are processed to the original payment method within 5-7 business days.</p>
        </div>

        <h2>6. Customer Responsibilities</h2>
        <p>As a customer, you agree to:</p>
        <ul>
            <li>Handle the rented saree with care and respect.</li>
            <li>Return the saree in the same condition as received (normal wear and tear excepted).</li>
            <li>Report any damage or issues immediately upon receipt.</li>
            <li>Not alter, modify, or tamper with the saree in any way.</li>
        </ul>

        <h2>7. Damages & Loss</h2>
        <p>In the event of damage or loss:</p>
        <ul>
            <li><strong>Minor Damage:</strong> May result in a partial deduction from the security deposit.</li>
            <li><strong>Major Damage or Loss:</strong> You will be charged the full replacement cost of the saree.</li>
            <li><strong>Inspection:</strong> All returns are inspected within 48 hours. You will be notified of any deductions.</li>
        </ul>

        <h2>8. Shipping & Delivery</h2>
        <p>We offer free delivery and return pickup for all rentals. Delivery timelines:</p>
        <ul>
            <li><strong>Metro Cities:</strong> 1-2 business days.</li>
            <li><strong>Tier 2 Cities:</strong> 2-4 business days.</li>
            <li><strong>Other Locations:</strong> 3-6 business days.</li>
        </ul>

        <h2>9. Intellectual Property</h2>
        <p>All content on the VASTRA™ platform, including images, text, logos, and designs, is the intellectual property of VASTRA™ and protected by copyright laws. You may not reproduce, distribute, or modify any content without our prior written consent.</p>

        <h2>10. Limitation of Liability</h2>
        <p>VASTRA™ is not liable for:</p>
        <ul>
            <li>Any indirect, incidental, or consequential damages.</li>
            <li>Loss of profits, data, or business opportunities.</li>
            <li>Any issues arising from third-party services (e.g., shipping, payment processing).</li>
        </ul>

        <h2>11. Termination</h2>
        <p>We reserve the right to suspend or terminate your account at our discretion, without prior notice, if you violate these terms or engage in fraudulent or harmful activities.</p>

        <h2>12. Governing Law</h2>
        <p>These terms are governed by the laws of India. Any disputes arising from these terms shall be subject to the exclusive jurisdiction of the courts in Chennai, India.</p>

        <h2>13. Changes to Terms</h2>
        <p>We may update these Terms & Conditions from time to time. We will notify you of significant changes by posting a notice on our website or sending an email. Your continued use of the platform constitutes acceptance of the updated terms.</p>

        <hr class="divider">

        <!-- Contact Section -->
        <div class="terms-contact">
            <h3>📬 Have Questions?</h3>
            <p>
                If you have any questions about these Terms & Conditions, please don't hesitate to reach out to us.
            </p>
            <p style="margin-top:8px;">
                <strong>Email:</strong> <a href="mailto:support@vastra.com">support@vastra.com</a><br>
                <strong>Phone:</strong> <a href="tel:+919876543210">+91 98765 43210</a><br>
                <strong>Address:</strong> VASTRA™, Chennai, India
            </p>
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