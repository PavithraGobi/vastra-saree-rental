<?php
require_once 'config/db.php';
require_once 'includes/auth.php';

$page_title = 'Privacy Policy — VASTRA™';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Privacy Policy — VASTRA™</title>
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
        
        .policy-page {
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
        .policy-header {
            margin-bottom: 32px;
            padding-bottom: 24px;
            border-bottom: 2px solid #E8E2DA;
        }
        .policy-header h1 {
            font-family: 'Playfair Display', serif;
            font-size: 32px;
            font-weight: 600;
            color: #3E1F1F;
            letter-spacing: -0.5px;
        }
        .policy-header .last-updated {
            font-size: 13px;
            color: #8A7A6A;
            margin-top: 4px;
        }
        .policy-header .last-updated strong {
            color: #6B1F2A;
        }
        
        /* ── Policy Content ── */
        .policy-content {
            background: #FFFFFF;
            border-radius: 8px;
            padding: 40px 48px;
            border: 1px solid #E8E2DA;
        }
        
        .policy-content h2 {
            font-family: 'Playfair Display', serif;
            font-size: 20px;
            color: #3E1F1F;
            margin-top: 32px;
            margin-bottom: 12px;
        }
        .policy-content h2:first-of-type {
            margin-top: 0;
        }
        
        .policy-content p {
            font-size: 14px;
            line-height: 1.8;
            color: #4A3A2A;
            margin-bottom: 16px;
        }
        
        .policy-content ul {
            margin: 12px 0 20px 24px;
        }
        .policy-content ul li {
            font-size: 14px;
            line-height: 1.8;
            color: #4A3A2A;
            margin-bottom: 8px;
        }
        .policy-content ul li strong {
            color: #3E1F1F;
        }
        
        .policy-content .highlight-box {
            background: #FAF6F0;
            border-left: 4px solid #C9A84C;
            padding: 16px 20px;
            margin: 20px 0;
            border-radius: 4px;
        }
        .policy-content .highlight-box p {
            margin-bottom: 0;
            color: #4A3A2A;
        }
        .policy-content .highlight-box strong {
            color: #6B1F2A;
        }
        
        .policy-content .divider {
            border: none;
            border-top: 1px solid #EDE5DB;
            margin: 32px 0;
        }
        
        /* ── Contact Section ── */
        .policy-contact {
            background: #F5F0EA;
            border-radius: 8px;
            padding: 24px 28px;
            margin-top: 32px;
            border: 1px solid #E8E2DA;
        }
        .policy-contact h3 {
            font-family: 'Playfair Display', serif;
            font-size: 18px;
            color: #3E1F1F;
            margin-bottom: 8px;
        }
        .policy-contact p {
            font-size: 14px;
            line-height: 1.8;
            color: #4A3A2A;
        }
        .policy-contact a {
            color: #6B1F2A;
            text-decoration: none;
            font-weight: 600;
        }
        .policy-contact a:hover {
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
            .policy-page {
                padding: 24px 16px 48px;
            }
            .policy-header h1 {
                font-size: 26px;
            }
            .policy-content {
                padding: 28px 20px;
            }
            .policy-content h2 {
                font-size: 18px;
            }
        }
        
        @media (max-width: 480px) {
            .policy-page {
                padding: 16px 12px 32px;
            }
            .breadcrumb {
                font-size: 12px;
            }
            .policy-header h1 {
                font-size: 22px;
            }
            .policy-content {
                padding: 20px 16px;
            }
            .policy-content h2 {
                font-size: 16px;
                margin-top: 24px;
            }
            .policy-content p,
            .policy-content ul li {
                font-size: 13px;
            }
            .policy-content ul {
                margin-left: 16px;
            }
            .policy-contact {
                padding: 18px 16px;
            }
        }
        
        @media print {
            .breadcrumb,
            .back-top {
                display: none !important;
            }
            .policy-content {
                border: none;
                padding: 0;
            }
            .policy-page {
                padding: 20px;
            }
        }
    </style>
</head>
<body>

<?php include 'includes/navbar.php'; ?>

<div class="policy-page">

    <!-- Breadcrumb -->
    <div class="breadcrumb">
        <a href="<?= url("index.php") ?>">Home</a>
        <span>›</span>
        <span>Privacy Policy</span>
    </div>

    <!-- Header -->
    <div class="policy-header">
        <h1>Privacy Policy</h1>
        <div class="last-updated">Last Updated: <strong>January 1, 2025</strong></div>
    </div>

    <!-- Content -->
    <div class="policy-content">
        
        <p>At <strong>VASTRA™</strong>, we are committed to protecting your privacy. This Privacy Policy explains how we collect, use, and safeguard your personal information when you use our platform.</p>

        <hr class="divider">

        <h2>1. Information We Collect</h2>
        <p>We collect information to provide better services to our users. The types of information we collect include:</p>
        <ul>
            <li><strong>Personal Information:</strong> Name, email address, phone number, shipping address, and payment details when you create an account or place an order.</li>
            <li><strong>Usage Data:</strong> Information about how you interact with our website, including pages visited, time spent, and browsing behaviour.</li>
            <li><strong>Device Information:</strong> IP address, browser type, operating system, and device identifiers to improve your experience.</li>
        </ul>

        <h2>2. How We Use Your Information</h2>
        <p>We use your information to provide and improve our services, including:</p>
        <ul>
            <li><strong>Processing Orders:</strong> To manage rentals, payments, and deliveries.</li>
            <li><strong>Communication:</strong> To send order confirmations, updates, and promotional offers (you can opt out anytime).</li>
            <li><strong>Personalisation:</strong> To recommend sarees and offers tailored to your preferences.</li>
            <li><strong>Security:</strong> To detect and prevent fraud or unauthorized activities.</li>
        </ul>

        <div class="highlight-box">
            <p><strong>✨ Your Trust Matters:</strong> We never sell or share your personal information with third parties for marketing purposes without your explicit consent.</p>
        </div>

        <h2>3. How We Protect Your Data</h2>
        <p>We implement industry-standard security measures to protect your data, including:</p>
        <ul>
            <li><strong>Encryption:</strong> All sensitive data is encrypted during transmission using SSL/TLS.</li>
            <li><strong>Access Control:</strong> Only authorized personnel have access to personal information.</li>
            <li><strong>Regular Audits:</strong> We conduct security reviews to identify and address potential vulnerabilities.</li>
        </ul>

        <h2>4. Cookies & Tracking</h2>
        <p>We use cookies to enhance your browsing experience and analyze website traffic. You can control cookie preferences through your browser settings. We do not use cookies for intrusive tracking.</p>
        <ul>
            <li><strong>Essential Cookies:</strong> Required for site functionality (e.g., login, cart).</li>
            <li><strong>Analytics Cookies:</strong> Help us understand how users interact with our site.</li>
            <li><strong>Preference Cookies:</strong> Remember your settings and preferences.</li>
        </ul>

        <h2>5. Third-Party Services</h2>
        <p>We may use trusted third-party services to process payments, deliver orders, and analyse traffic. These providers are contractually obligated to protect your data and only use it for specified purposes.</p>

        <h2>6. Your Rights</h2>
        <p>You have the right to:</p>
        <ul>
            <li><strong>Access:</strong> Request a copy of the personal data we hold about you.</li>
            <li><strong>Correction:</strong> Update or correct inaccurate information.</li>
            <li><strong>Deletion:</strong> Request deletion of your personal data (subject to legal obligations).</li>
            <li><strong>Opt-Out:</strong> Unsubscribe from marketing communications at any time.</li>
        </ul>

        <div class="highlight-box">
            <p><strong>📧 Need to update your data?</strong> Log in to your account or contact us at <strong>support@vastra.com</strong>.</p>
        </div>

        <h2>7. Data Retention</h2>
        <p>We retain your personal information only as long as necessary to provide our services, comply with legal obligations, and resolve disputes. Order records are typically retained for 5 years for accounting and warranty purposes.</p>

        <h2>8. Children's Privacy</h2>
        <p>VASTRA™ does not knowingly collect personal information from children under 18 years of age. Our platform is intended for adults. If we discover that a child has provided us with personal data, we will delete it immediately.</p>

        <h2>9. Changes to This Policy</h2>
        <p>We may update this Privacy Policy periodically to reflect changes in our practices or legal requirements. We will notify you of significant changes by posting a notice on our website or sending an email.</p>

        <hr class="divider">

        <!-- Contact Section -->
        <div class="policy-contact">
            <h3>📬 Have Questions?</h3>
            <p>
                If you have any questions, concerns, or requests regarding your privacy, please don't hesitate to reach out to us.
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