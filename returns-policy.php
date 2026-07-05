<?php
require_once 'config/db.php';
require_once 'config/app.php';
require_once 'includes/auth.php';

$pageTitle    = 'Shipping & Returns Policy — VASTRA™';
$metaDesc     = 'Shipping timelines, rental return process, damage policy, late fees, and refund timelines for VASTRA saree rentals.';
$canonicalUrl = SITE_URL . '/returns-policy.php';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= htmlspecialchars($pageTitle) ?></title>
    <meta name="description" content="<?= htmlspecialchars($metaDesc) ?>">
    <link rel="canonical" href="<?= htmlspecialchars($canonicalUrl) ?>">

    <meta property="og:type" content="website">
    <meta property="og:title" content="<?= htmlspecialchars($pageTitle) ?>">
    <meta property="og:description" content="<?= htmlspecialchars($metaDesc) ?>">
    <meta property="og:url" content="<?= htmlspecialchars($canonicalUrl) ?>">
    <meta property="og:site_name" content="VASTRA">

    <link rel="icon" type="image/svg+xml" href="<?= asset("favicon.svg") ?>">
    <link href="https://fonts.googleapis.com/css2?family=Playfair+Display:ital,wght@0,400;0,500;0,600;0,700;1,400&family=DM+Sans:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="<?= url("css/style.css") ?>">
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body { font-family: 'DM Sans', sans-serif; background: #FAF8F5; color: #1A1A1A; }

        .policy-wrap { max-width: 880px; margin: 0 auto; padding: 32px 24px 60px; }

        /* ── BREADCRUMB ── */
        .breadcrumb { display: flex; align-items: center; gap: 8px; font-size: 13px; color: #8A7A6A; margin-bottom: 24px; }
        .breadcrumb a { color: #6B1F2A; text-decoration: none; }
        .breadcrumb a:hover { color: #C9A84C; }
        .breadcrumb .sep { color: #C9A84C; }

        /* ── HERO ── */
        .policy-hero { text-align: center; padding: 12px 0 28px; }
        .policy-hero h1 { font-family: 'Playfair Display', serif; font-size: 30px; font-weight: 700; color: #1A1A1A; margin-bottom: 8px; }
        .policy-hero p { font-size: 14px; color: #8A7A6A; max-width: 520px; margin: 0 auto; }

        .policy-nav { display: flex; justify-content: center; gap: 10px; margin-top: 22px; flex-wrap: wrap; }
        .policy-nav a {
            font-size: 12px; font-weight: 500; color: #6B1F2A;
            background: #F5F0EA; border: 1px solid #EDE5DB;
            padding: 7px 18px; border-radius: 20px; text-decoration: none;
            transition: all 0.2s;
        }
        .policy-nav a:hover { border-color: #C9A84C; color: #4A1520; }

        /* ── SECTIONS ── */
        .policy-section { margin-bottom: 48px; scroll-margin-top: 24px; }
        .policy-section h2 {
            font-family: 'Playfair Display', serif; font-size: 22px; font-weight: 600;
            color: #1A1A1A; border-bottom: 1px solid #EDE5DB; padding-bottom: 12px; margin-bottom: 20px;
        }
        .policy-section h3 { font-size: 15px; font-weight: 600; color: #1A1A1A; margin: 22px 0 8px; }
        .policy-section p { font-size: 14px; line-height: 1.8; color: #6A5A4A; margin: 0 0 12px; }
        .policy-section ul { margin: 0 0 16px; padding-left: 20px; }
        .policy-section li { font-size: 14px; line-height: 1.85; color: #6A5A4A; margin-bottom: 6px; }

        .policy-note {
            background: #F5F0EA; border-left: 3px solid #C9A84C;
            padding: 14px 18px; border-radius: 6px; font-size: 13px;
            color: #6A5A4A; margin: 18px 0;
        }

        .fee-table { width: 100%; border-collapse: collapse; margin: 18px 0; font-size: 13px; }
        .fee-table th, .fee-table td { text-align: left; padding: 10px 14px; border: 1px solid #EDE5DB; }
        .fee-table th { background: #6B1F2A; color: #fff; font-weight: 600; }
        .fee-table tr:nth-child(even) { background: #F5F0EA; }

        .policy-cta {
            text-align: center; background: #F5F0EA; border: 1px dashed #C9A84C;
            border-radius: 10px; padding: 28px; margin-top: 48px;
        }
        .policy-cta p { margin: 0 0 14px; color: #6A5A4A; font-size: 14px; }
        .policy-cta a.btn {
            display: inline-block; background: #6B1F2A; color: #fff;
            padding: 10px 28px; border-radius: 8px; font-weight: 600; font-size: 14px; text-decoration: none;
            transition: all 0.2s;
        }
        .policy-cta a.btn:hover { background: #4A1520; }

        @media (max-width: 768px) {
            .policy-wrap { padding: 20px 16px 40px; }
            .policy-hero h1 { font-size: 24px; }
        }
    </style>
</head>
<body>

<?php include 'includes/navbar.php'; ?>

<div class="policy-wrap">

    <div class="breadcrumb">
        <a href="<?= url("index.php") ?>">Home</a>
        <span class="sep">›</span>
        <span>Shipping &amp; Returns Policy</span>
    </div>

    <div class="policy-hero">
        <h1>Shipping &amp; Returns Policy</h1>
        <p>Everything you need to know about delivery timelines and returning your rented saree, hassle-free.</p>
        <div class="policy-nav">
            <a href="#shipping">Shipping</a>
            <a href="#returns">Returns &amp; Damage</a>
            <a href="#refunds">Refunds</a>
        </div>
    </div>

    <!-- ============ SHIPPING ============ -->
    <section class="policy-section" id="shipping">
        <h2>Shipping Policy</h2>

        <p>We dispatch every saree freshly dry-cleaned, steam-pressed, and packed in a protective garment bag to ensure it reaches you in pristine condition.</p>

        <h3>Delivery Timelines</h3>
        <ul>
            <li>Metro cities: 2–3 business days from order confirmation</li>
            <li>Tier-2 &amp; Tier-3 cities: 3–5 business days</li>
            <li>Remote / rural pin codes: 5–7 business days</li>
        </ul>

        <h3>Rental Window</h3>
        <p>Your rental period begins the day the saree is marked "Delivered" and runs for the duration selected at checkout. Please plan your event date with the delivery window in mind.</p>

        <div class="policy-note">
            Need it by a specific date? Choose <strong>Express Delivery</strong> at checkout for guaranteed arrival 24 hours before your event, available in serviceable pin codes.
        </div>

        <h3>Tracking</h3>
        <p>A tracking link is sent via SMS and WhatsApp once your order is shipped. You can also check status anytime from <a href="<?= url("orders.php") ?>">My Orders</a>.</p>
    </section>

    <!-- ============ RETURNS ============ -->
    <section class="policy-section" id="returns">
        <h2>Returns &amp; Damage Policy</h2>

        <p>Since VASTRA is a rental service, "returning" your order means sending the saree back to us at the end of your rental period — not a purchase return.</p>

        <h3>How to Return</h3>
        <ul>
            <li>Pack the saree (and blouse/petticoat, if included) back into the same garment bag it arrived in</li>
            <li>Schedule a free reverse pickup from <a href="<?= url("orders.php") ?>">My Orders</a>, or drop it at any partner courier point</li>
            <li>Pickup must be scheduled on or before your rental end date</li>
        </ul>

        <h3>Late Returns</h3>
        <table class="fee-table">
            <tr><th>Delay</th><th>Fee</th></tr>
            <tr><td>1–2 days late</td><td>₹150/day</td></tr>
            <tr><td>3–5 days late</td><td>₹300/day</td></tr>
            <tr><td>Beyond 5 days</td><td>Full retail value charged, less rental fee already paid</td></tr>
        </table>

        <h3>Damage &amp; Loss</h3>
        <p>Minor wear from normal use is expected and not charged. The following are assessed against your security deposit:</p>
        <ul>
            <li>Stains that don't lift with standard dry-cleaning (mehendi, oil, wine, makeup)</li>
            <li>Tears, pulled threads, or sequin/embroidery loss</li>
            <li>Burns, perfume/deodorant damage, or color bleeding from improper storage</li>
            <li>Missing blouse, petticoat, or fall/pico that was included with the order</li>
        </ul>
        <p>Our quality team inspects every return within 48 hours of receipt and shares a photo report if any deduction is proposed, before it's finalized.</p>

        <div class="policy-note">
            Lost or beyond-repair items are charged at full retail value of the saree, as listed on the product page at the time of your order.
        </div>
    </section>

    <!-- ============ REFUNDS ============ -->
    <section class="policy-section" id="refunds">
        <h2>Refunds</h2>

        <h3>Security Deposit Refund</h3>
        <p>If no damage is found, your security deposit is refunded to the original payment method within 5–7 business days of the saree reaching our facility.</p>

        <h3>Order Cancellations</h3>
        <ul>
            <li>Cancelled before dispatch: full refund, processed in 3–5 business days</li>
            <li>Cancelled after dispatch: rental fee is non-refundable; deposit is refunded after the saree is returned unused and unworn</li>
        </ul>

        <h3>Wrong or Damaged Item Received</h3>
        <p>If you receive the wrong saree or one that's already damaged, report it within 24 hours of delivery with photos via <a href="<?= url("contact.php") ?>">Contact Us</a> or WhatsApp. We'll arrange a free replacement or full refund — no questions asked.</p>
    </section>

    <div class="policy-cta">
        <p>Still have a question about your order?</p>
        <a href="<?= url("contact.php") ?>" class="btn">Contact Support</a>
    </div>

</div>

<?php include 'includes/footer.php'; ?>
<script>const SITE_URL = '<?= SITE_URL ?>';</script>
<script src="<?= url('js/main.js') ?>"></script>
</body>
</html>