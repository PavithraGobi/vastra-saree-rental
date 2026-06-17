<?php
require_once 'config/db.php';
require_once 'includes/auth.php';
requireLogin();

$id = (int)($_GET['id'] ?? 0);
if (!$id) {
    header('Location: /vastra/browse.php');
    exit;
}

$stmt = $pdo->prepare("SELECT * FROM sarees WHERE id = ? AND available = 1");
$stmt->execute([$id]);
$saree = $stmt->fetch();

if (!$saree) {
    header('Location: /vastra/browse.php');
    exit;
}

// Wishlist status
$stmt = $pdo->prepare("SELECT id FROM wishlist WHERE user_id = ? AND saree_id = ?");
$stmt->execute([$_SESSION['user_id'], $id]);
$isWishlisted = $stmt->fetch() ? true : false;

// Reviews
$stmt = $pdo->prepare("
    SELECT r.*, u.name AS reviewer_name
    FROM reviews r
    JOIN users u ON r.user_id = u.id
    WHERE r.saree_id = ?
    ORDER BY r.created_at DESC
");
$stmt->execute([$id]);
$reviews = $stmt->fetchAll();

$avgRating = !empty($reviews) ? array_sum(array_column($reviews, 'rating')) / count($reviews) : 0;

// Related products
$stmt = $pdo->prepare("
    SELECT * FROM sarees 
    WHERE available = 1 AND occasion = ? AND id != ? 
    ORDER BY id DESC LIMIT 4
");
$stmt->execute([$saree['occasion'], $id]);
$relatedProducts = $stmt->fetchAll();

$img = $saree['image'];
$src = str_starts_with($img, 'http') ? $img : '/vastra/uploads/sarees/' . $img;
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= htmlspecialchars($saree['name']) ?> — VASTRA™</title>
    <link rel="icon" type="image/svg+xml" href="/vastra/assets/favicon.svg">
    <link href="https://fonts.googleapis.com/css2?family=Playfair+Display:ital,wght@0,400;0,500;0,600;0,700;1,400&family=DM+Sans:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="/vastra/css/style.css">
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }
        
        .product-wrap {
            max-width: 1200px;
            margin: 0 auto;
            padding: 40px 5%;
        }
        
        /* Breadcrumb */
        .breadcrumb {
            display: flex;
            gap: 8px;
            align-items: center;
            font-size: 12px;
            color: #999;
            margin-bottom: 32px;
        }
        .breadcrumb a {
            color: #666;
            text-decoration: none;
        }
        .breadcrumb a:hover {
            color: var(--maroon);
        }
        
        /* Product Layout */
        .product-layout {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 60px;
            align-items: start;
        }
        
        /* Image */
        .product-img-wrap {
            position: relative;
            background: var(--cream-dark);
            overflow: hidden;
            border-radius: 20px;
        }
        .product-main-img {
            width: 100%;
            height: 500px;
            object-fit: cover;
            display: block;
        }
        .product-badge {
            position: absolute;
            top: 16px;
            left: 16px;
            padding: 5px 14px;
            font-size: 10px;
            font-weight: 600;
            letter-spacing: 1px;
            text-transform: uppercase;
            background: var(--maroon);
            color: var(--gold);
            border-radius: 30px;
        }
        
        /* Details */
        .product-detail-col {
            padding: 0;
        }
        
        .product-occasion-tag {
            display: inline-block;
            background: var(--cream-dark);
            color: #666;
            font-size: 11px;
            font-weight: 500;
            padding: 4px 12px;
            border-radius: 20px;
        }
        
        .wishlist-btn {
            width: 44px;
            height: 44px;
            border-radius: 50%;
            border: 1px solid var(--border);
            background: var(--white);
            font-size: 18px;
            cursor: pointer;
            display: flex;
            align-items: center;
            justify-content: center;
            transition: all 0.2s;
        }
        .wishlist-btn:hover {
            border-color: #e53e3e;
            transform: scale(1.05);
        }
        .wishlist-btn.wishlisted {
            background: #FFEBEE;
            border-color: #e53e3e;
            color: #e53e3e;
        }
        
        .product-name {
            font-family: 'Playfair Display', serif;
            font-size: 28px;
            font-weight: 500;
            color: var(--charcoal);
            margin: 16px 0 12px;
            line-height: 1.2;
        }
        
        .avg-rating {
            display: flex;
            align-items: center;
            gap: 10px;
            margin-bottom: 16px;
        }
        .avg-num {
            font-family: 'Playfair Display', serif;
            font-size: 18px;
            font-weight: 600;
            color: var(--maroon);
        }
        .avg-stars {
            color: var(--gold);
            font-size: 13px;
        }
        .avg-count {
            font-size: 12px;
            color: #999;
        }
        
        .product-meta {
            display: flex;
            gap: 24px;
            margin: 20px 0;
            padding: 16px 0;
            border-top: 1px solid var(--cream-dark);
            border-bottom: 1px solid var(--cream-dark);
        }
        .meta-item {
            display: flex;
            flex-direction: column;
            gap: 4px;
        }
        .meta-label {
            font-size: 10px;
            text-transform: uppercase;
            color: #999;
        }
        .meta-value {
            font-size: 14px;
            font-weight: 500;
            color: #333;
        }
        
        .product-description {
            color: #666;
            line-height: 1.7;
            margin-bottom: 24px;
            font-size: 14px;
        }
        
        .product-pricing {
            background: var(--cream-dark);
            padding: 20px;
            margin-bottom: 28px;
            border: 1px solid var(--border);
            border-radius: 16px;
        }
        .pricing-row {
            display: flex;
            align-items: center;
            gap: 20px;
        }
        .pricing-item {
            text-align: center;
            flex: 1;
        }
        .pricing-amount {
            font-size: 24px;
            font-weight: 700;
            color: var(--maroon);
        }
        .pricing-label {
            font-size: 11px;
            color: #999;
            text-transform: uppercase;
            margin-top: 5px;
        }
        .pricing-divider {
            width: 1px;
            height: 40px;
            background: var(--border);
        }
        
        /* Professional Date Picker Section */
        .date-picker-section {
            margin-bottom: 24px;
        }
        .date-picker-section h3 {
            font-size: 16px;
            font-weight: 600;
            color: #333;
            margin-bottom: 16px;
        }
        
        /* Custom Date Input Wrapper */
        .date-inputs {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 16px;
        }
        .date-input-wrapper {
            position: relative;
        }
        .date-input-wrapper input {
            width: 100%;
            padding: 14px 16px;
            border: 1px solid var(--border);
            border-radius: 12px;
            font-size: 13px;
            font-family: 'DM Sans', sans-serif;
            background: var(--white);
            cursor: pointer;
            transition: all 0.2s;
            color: #333;
        }
        .date-input-wrapper input:focus {
            outline: none;
            border-color: var(--gold);
            box-shadow: 0 0 0 3px rgba(201,168,76,0.1);
        }
        .date-input-wrapper label {
            display: block;
            font-size: 11px;
            font-weight: 500;
            color: #666;
            margin-bottom: 6px;
        }
        
        /* Calendar Icon inside input */
        .date-input-wrapper {
            position: relative;
        }
        .date-input-wrapper input[type="date"]::-webkit-calendar-picker-indicator {
            position: absolute;
            right: 16px;
            top: 50%;
            transform: translateY(-50%);
            cursor: pointer;
            opacity: 0.6;
            transition: opacity 0.2s;
        }
        .date-input-wrapper input[type="date"]::-webkit-calendar-picker-indicator:hover {
            opacity: 1;
        }
        
        /* Price Calculator */
        .price-calculator {
            background: var(--cream-dark);
            padding: 16px 20px;
            margin-top: 20px;
            border-radius: 16px;
            border: 1px solid var(--border);
        }
        .calc-row {
            display: flex;
            justify-content: space-between;
            font-size: 13px;
            padding: 10px 0;
            color: #666;
            border-bottom: 1px solid var(--border);
        }
        .calc-row:last-child {
            border-bottom: none;
        }
        .calc-total {
            font-weight: 700;
            font-size: 16px;
            color: var(--maroon);
            margin-top: 4px;
            padding-top: 10px;
        }
        
        /* Action Buttons */
        .product-actions {
            display: flex;
            gap: 14px;
            margin: 24px 0 16px;
        }
        .btn-lg {
            flex: 1;
            text-align: center;
            padding: 14px 24px;
            font-size: 13px;
            font-weight: 600;
            letter-spacing: 1px;
            text-transform: uppercase;
            border-radius: 40px;
            cursor: pointer;
            transition: all 0.2s;
            border: none;
        }
        .btn-primary {
            background: var(--maroon);
            color: var(--white);
        }
        .btn-primary:hover {
            background: var(--maroon-dark);
            transform: translateY(-2px);
        }
        .btn-gold {
            background: var(--gold);
            color: var(--charcoal);
        }
        .btn-gold:hover {
            background: var(--gold-light);
            transform: translateY(-2px);
        }
        
        .avail-btn {
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 8px;
            width: 100%;
            padding: 12px;
            border: 1px solid var(--border);
            border-radius: 40px;
            color: #666;
            font-size: 12px;
            font-weight: 500;
            background: transparent;
            text-decoration: none;
            margin-bottom: 20px;
            transition: all 0.2s;
        }
        .avail-btn:hover {
            border-color: var(--gold);
            color: var(--maroon);
        }
        
        .trust-badges {
            display: grid;
            grid-template-columns: repeat(4, 1fr);
            gap: 12px;
            margin-top: 20px;
        }
        .trust-badge {
            display: flex;
            flex-direction: column;
            align-items: center;
            gap: 6px;
            padding: 12px 8px;
            background: var(--cream-dark);
            border: 1px solid var(--border);
            border-radius: 12px;
            font-size: 11px;
            font-weight: 500;
            color: #666;
            text-align: center;
            text-decoration: none;
            transition: all 0.2s;
        }
        .trust-badge:hover {
            border-color: var(--gold);
            transform: translateY(-2px);
        }
        .trust-icon {
            font-size: 18px;
        }
        
        /* Related Products */
        .related-section {
            margin-top: 60px;
            padding: 48px 0;
            border-top: 1px solid var(--cream-dark);
        }
        .sec-title {
            font-family: 'Playfair Display', serif;
            font-size: 24px;
            text-align: center;
            color: var(--charcoal);
            margin-bottom: 8px;
        }
        .sec-sub {
            text-align: center;
            color: #999;
            font-size: 13px;
            margin-bottom: 32px;
        }
        .related-grid {
            display: grid;
            grid-template-columns: repeat(4, 1fr);
            gap: 24px;
        }
        .related-card {
            background: var(--white);
            border: 1px solid var(--border);
            border-radius: 16px;
            overflow: hidden;
            transition: all 0.2s;
            text-decoration: none;
            color: inherit;
        }
        .related-card:hover {
            transform: translateY(-4px);
            border-color: var(--gold);
            box-shadow: 0 8px 20px rgba(0,0,0,0.05);
        }
        .related-img {
            height: 220px;
            overflow: hidden;
        }
        .related-img img {
            width: 100%;
            height: 100%;
            object-fit: cover;
            transition: transform 0.3s;
        }
        .related-card:hover .related-img img {
            transform: scale(1.03);
        }
        .related-info {
            padding: 15px;
        }
        .related-name {
            font-family: 'Playfair Display', serif;
            font-size: 14px;
            font-weight: 500;
        }
        .related-price {
            font-size: 16px;
            font-weight: 700;
            color: var(--maroon);
        }
        .related-price small {
            font-size: 11px;
            font-weight: 400;
            color: #999;
        }
        
        /* Reviews */
        .reviews-section {
            max-width: 800px;
            margin: 0 auto;
            padding: 48px 0;
        }
        .reviews-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 24px;
            flex-wrap: wrap;
        }
        .reviews-title {
            font-family: 'Playfair Display', serif;
            font-size: 22px;
            color: var(--charcoal);
        }
        .write-review-btn {
            background: var(--gold);
            color: var(--charcoal);
            padding: 8px 20px;
            border-radius: 30px;
            font-size: 12px;
            font-weight: 500;
            border: none;
            cursor: pointer;
            transition: all 0.2s;
        }
        .write-review-btn:hover {
            background: var(--gold-light);
        }
        .review-card {
            background: var(--white);
            border: 1px solid var(--cream-dark);
            border-radius: 16px;
            padding: 20px;
            margin-bottom: 16px;
        }
        .review-top {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 12px;
        }
        .reviewer-info {
            display: flex;
            align-items: center;
            gap: 12px;
        }
        .reviewer-avatar {
            width: 40px;
            height: 40px;
            border-radius: 50%;
            background: var(--maroon);
            color: var(--white);
            display: flex;
            align-items: center;
            justify-content: center;
            font-weight: 600;
        }
        .reviewer-name {
            font-weight: 600;
            font-size: 14px;
        }
        .review-date {
            font-size: 11px;
            color: #999;
        }
        .review-stars {
            color: var(--gold);
            font-size: 12px;
        }
        .review-text {
            font-size: 13px;
            color: #666;
            line-height: 1.6;
            margin-top: 10px;
        }
        .no-reviews {
            text-align: center;
            padding: 40px;
            color: #999;
        }
        
        /* Modal */
        .review-modal {
            position: fixed;
            inset: 0;
            background: rgba(0,0,0,0.5);
            z-index: 1000;
            display: flex;
            align-items: center;
            justify-content: center;
            opacity: 0;
            visibility: hidden;
            transition: all 0.3s;
        }
        .review-modal.show {
            opacity: 1;
            visibility: visible;
        }
        .review-modal-box {
            background: var(--white);
            border-radius: 20px;
            padding: 32px;
            width: 100%;
            max-width: 460px;
        }
        .review-modal-title {
            font-family: 'Playfair Display', serif;
            font-size: 22px;
            color: var(--charcoal);
            margin-bottom: 16px;
        }
        .star-rating {
            display: flex;
            gap: 8px;
            margin: 16px 0;
        }
        .star {
            font-size: 28px;
            cursor: pointer;
            color: #DDD;
            transition: color 0.2s;
        }
        .star.active, .star:hover {
            color: var(--gold);
        }
        .review-textarea {
            width: 100%;
            padding: 12px;
            border: 1px solid var(--border);
            border-radius: 12px;
            font-size: 13px;
            resize: vertical;
            min-height: 100px;
            outline: none;
        }
        .review-textarea:focus {
            border-color: var(--gold);
        }
        .modal-btns {
            display: flex;
            gap: 12px;
            margin-top: 20px;
        }
        
        /* Flatpickr Custom Theme */
        .flatpickr-calendar {
            background: var(--white);
            border: 1px solid var(--border);
            border-radius: 16px;
            box-shadow: 0 10px 30px rgba(0,0,0,0.1);
            font-family: 'DM Sans', sans-serif;
            width: 280px;
        }
        .flatpickr-day.selected,
        .flatpickr-day.startRange,
        .flatpickr-day.endRange {
            background: var(--maroon);
            border-color: var(--maroon);
            color: #fff;
        }
        .flatpickr-day.selected:hover,
        .flatpickr-day.startRange:hover,
        .flatpickr-day.endRange:hover {
            background: var(--maroon-dark);
            border-color: var(--maroon-dark);
        }
        .flatpickr-day.inRange {
            background: rgba(107,31,42,0.1);
            border-color: rgba(107,31,42,0.1);
        }
        .flatpickr-day.today {
            border-color: var(--gold);
        }
        .flatpickr-day.today:hover {
            background: var(--gold);
            border-color: var(--gold);
            color: var(--charcoal);
        }
        .flatpickr-current-month .flatpickr-monthDropdown-months,
        .flatpickr-current-month input.cur-year {
            font-family: 'DM Sans', sans-serif;
        }
        .flatpickr-months .flatpickr-prev-month,
        .flatpickr-months .flatpickr-next-month {
            fill: var(--maroon);
        }
        .flatpickr-weekdays {
            background: var(--cream);
        }
        .flatpickr-weekday {
            color: var(--maroon);
            font-weight: 600;
        }
        
        @media (max-width: 900px) {
            .product-layout {
                grid-template-columns: 1fr;
                gap: 32px;
            }
            .related-grid {
                grid-template-columns: repeat(2, 1fr);
            }
        }
        
        @media (max-width: 600px) {
            .related-grid {
                grid-template-columns: 1fr;
            }
            .trust-badges {
                grid-template-columns: repeat(2, 1fr);
            }
            .pricing-row {
                flex-direction: column;
            }
            .pricing-divider {
                display: none;
            }
            .date-inputs {
                grid-template-columns: 1fr;
            }
        }
    </style>
    <!-- Flatpickr CSS -->
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/flatpickr/dist/flatpickr.min.css">
</head>
<body>

<?php include 'includes/navbar.php'; ?>

<div class="product-wrap">

    <div class="breadcrumb">
        <a href="/vastra/index.php">Home</a>
        <span>›</span>
        <a href="/vastra/browse.php">Browse</a>
        <span>›</span>
        <span><?= htmlspecialchars($saree['name']) ?></span>
    </div>

    <div class="product-layout">

        <!-- LEFT: Image -->
        <div class="product-img-col">
            <div class="product-img-wrap">
                <?php if ($saree['badge']): ?>
                    <span class="product-badge"><?= htmlspecialchars($saree['badge']) ?></span>
                <?php endif; ?>
                <img src="<?= htmlspecialchars($src) ?>" alt="<?= htmlspecialchars($saree['name']) ?>" class="product-main-img">
            </div>
        </div>

        <!-- RIGHT: Details -->
        <div class="product-detail-col">

            <div style="display:flex; justify-content:space-between; align-items:center;">
                <div class="product-occasion-tag"><?= htmlspecialchars($saree['occasion']) ?></div>
                <button class="wishlist-btn <?= $isWishlisted ? 'wishlisted' : '' ?>" id="wishlistBtn" onclick="toggleWishlist(<?= $saree['id'] ?>)">
                    <?= $isWishlisted ? '❤️' : '♡' ?>
                </button>
            </div>

            <h1 class="product-name"><?= htmlspecialchars($saree['name']) ?></h1>

            <?php if (!empty($reviews)): ?>
                <div class="avg-rating">
                    <span class="avg-num"><?= number_format($avgRating, 1) ?></span>
                    <span class="avg-stars"><?php for ($s = 1; $s <= 5; $s++): ?><?= $s <= round($avgRating) ? '★' : '☆' ?><?php endfor; ?></span>
                    <span class="avg-count">(<?= count($reviews) ?>)</span>
                </div>
            <?php else: ?>
                <div style="font-size:12px; color:#999; margin-bottom:12px;">No reviews yet</div>
            <?php endif; ?>

            <div class="product-meta">
                <div class="meta-item"><span class="meta-label">FABRIC</span><span class="meta-value"><?= htmlspecialchars($saree['fabric']) ?></span></div>
                <div class="meta-item"><span class="meta-label">COLOR</span><span class="meta-value"><?= htmlspecialchars($saree['color']) ?></span></div>
                <div class="meta-item"><span class="meta-label">OCCASION</span><span class="meta-value"><?= htmlspecialchars($saree['occasion']) ?></span></div>
            </div>

            <p class="product-description"><?= htmlspecialchars($saree['description'] ?: 'Experience the elegance of this premium saree.') ?></p>

            <div class="product-pricing">
                <div class="pricing-row">
                    <div class="pricing-item"><div class="pricing-amount">₹<?= number_format($saree['price_per_day']) ?></div><div class="pricing-label">Per Day</div></div>
                    <div class="pricing-divider"></div>
                    <div class="pricing-item"><div class="pricing-amount">₹<?= number_format($saree['deposit_amount']) ?></div><div class="pricing-label">Deposit</div></div>
                </div>
            </div>

            <!-- Professional Date Picker -->
            <div class="date-picker-section">
                <h3>Select Rental Dates</h3>
                <div class="date-inputs">
                    <div class="date-input-wrapper">
                        <label>From Date</label>
                        <input type="text" id="rentalFrom" class="datepicker" placeholder="Select pickup date" readonly>
                    </div>
                    <div class="date-input-wrapper">
                        <label>To Date</label>
                        <input type="text" id="rentalTo" class="datepicker" placeholder="Select return date" readonly>
                    </div>
                </div>

                <div class="price-calculator" id="priceCalc" style="display:none;">
                    <div class="calc-row"><span>Days</span><span id="calcDays">0</span></div>
                    <div class="calc-row"><span>Rental</span><span id="calcRental">₹0</span></div>
                    <div class="calc-row"><span>Deposit</span><span id="calcDeposit">₹<?= number_format($saree['deposit_amount']) ?></span></div>
                    <div class="calc-row calc-total"><span>Total</span><span id="calcTotal">₹0</span></div>
                </div>
            </div>

            <div class="product-actions">
                <button class="btn-lg btn-primary" onclick="addToCart(<?= $saree['id'] ?>)">Add to Cart</button>
                <button class="btn-lg btn-gold" onclick="bookNow(<?= $saree['id'] ?>)">Book Now</button>
            </div>

            <a href="/vastra/availability.php?id=<?= $saree['id'] ?>" class="avail-btn">📅 Check Full Availability</a>

            <div class="trust-badges">
                <div class="trust-badge"><span class="trust-icon">🚚</span><span>Free Delivery</span></div>
                <div class="trust-badge"><span class="trust-icon">🔒</span><span>Secure</span></div>
                <div class="trust-badge"><span class="trust-icon">↩️</span><span>Easy Return</span></div>
                <a href="/vastra/wishlist.php" class="trust-badge"><span class="trust-icon">❤️</span><span>Wishlist</span></a>
            </div>

        </div>
    </div>
</div>

<!-- Related Products -->
<?php if (!empty($relatedProducts)): ?>
<section class="related-section">
    <h2 class="sec-title">You May Also Like</h2>
    <div class="related-grid">
        <?php foreach ($relatedProducts as $related):
            $relImg = $related['image'];
            $relSrc = str_starts_with($relImg, 'http') ? $relImg : '/vastra/uploads/sarees/' . $relImg;
        ?>
        <a href="/vastra/product.php?id=<?= $related['id'] ?>" class="related-card">
            <div class="related-img"><img src="<?= htmlspecialchars($relSrc) ?>" alt="<?= htmlspecialchars($related['name']) ?>"></div>
            <div class="related-info"><div class="related-name"><?= htmlspecialchars($related['name']) ?></div><div class="related-price">₹<?= number_format($related['price_per_day']) ?><small>/day</small></div></div>
        </a>
        <?php endforeach; ?>
    </div>
</section>
<?php endif; ?>

<!-- Reviews -->
<div class="reviews-section">
    <div class="reviews-header">
        <h2 class="reviews-title">Reviews (<?= count($reviews) ?>)</h2>
        <button class="write-review-btn" onclick="openReviewModal()">Write Review</button>
    </div>

    <?php if (empty($reviews)): ?>
        <div class="no-reviews">✨ No reviews yet. Be the first!</div>
    <?php else: ?>
        <?php foreach ($reviews as $review): ?>
            <div class="review-card">
                <div class="review-top">
                    <div class="reviewer-info">
                        <div class="reviewer-avatar"><?= strtoupper(substr($review['reviewer_name'], 0, 1)) ?></div>
                        <div><div class="reviewer-name"><?= htmlspecialchars($review['reviewer_name']) ?></div><div class="review-date"><?= date('d M Y', strtotime($review['created_at'])) ?></div></div>
                    </div>
                    <div class="review-stars"><?php for ($s = 1; $s <= 5; $s++): ?><?= $s <= $review['rating'] ? '★' : '☆' ?><?php endfor; ?></div>
                </div>
                <?php if ($review['review_text']): ?><p class="review-text">"<?= htmlspecialchars($review['review_text']) ?>"</p><?php endif; ?>
            </div>
        <?php endforeach; ?>
    <?php endif; ?>
</div>

<!-- Review Modal -->
<div class="review-modal" id="reviewModal">
    <div class="review-modal-box">
        <h2 class="review-modal-title">Write a Review</h2>
        <select id="rentalSelect" style="width:100%; padding:12px; border:1px solid var(--border); border-radius:12px; margin-bottom:16px;">
            <option value="">Select your rental</option>
            <?php
            $stmt = $pdo->prepare("SELECT id, rental_from, rental_to FROM rentals WHERE user_id = ? AND saree_id = ?");
            $stmt->execute([$_SESSION['user_id'], $id]);
            foreach ($stmt->fetchAll() as $ur): ?>
                <option value="<?= $ur['id'] ?>"><?= date('d M Y', strtotime($ur['rental_from'])) ?> - <?= date('d M Y', strtotime($ur['rental_to'])) ?></option>
            <?php endforeach; ?>
        </select>

        <div class="star-rating" id="starRating">
            <?php for ($s = 1; $s <= 5; $s++): ?>
                <span class="star" data-val="<?= $s ?>" onclick="setRating(<?= $s ?>)" onmouseover="hoverRating(<?= $s ?>)" onmouseout="resetHover()">★</span>
            <?php endfor; ?>
        </div>
        <input type="hidden" id="selectedRating" value="0">
        <textarea class="review-textarea" id="reviewText" placeholder="Share your experience..."></textarea>
        
        <div class="modal-btns">
            <button class="btn-lg btn-primary" style="padding:10px;" onclick="submitReview(<?= $saree['id'] ?>)">Submit</button>
            <button class="btn-lg" style="background:var(--cream-dark); color:#666;" onclick="closeReviewModal()">Cancel</button>
        </div>
    </div>
</div>

<?php include 'includes/footer.php'; ?>
<div id="toast"></div>
<script src="https://cdn.jsdelivr.net/npm/flatpickr"></script>
<script src="/vastra/js/main.js"></script>
<script>
const pricePerDay = <?= $saree['price_per_day'] ?>;
const depositAmt = <?= $saree['deposit_amount'] ?>;

let fromPicker, toPicker;

// Initialize Flatpickr Date Pickers
fromPicker = flatpickr("#rentalFrom", {
    dateFormat: "Y-m-d",
    minDate: "today",
    onChange: function(selectedDates, dateStr, instance) {
        if (dateStr) {
            toPicker.set('minDate', dateStr);
        }
        calculatePrice();
    },
    placeholder: "Select date"
});

toPicker = flatpickr("#rentalTo", {
    dateFormat: "Y-m-d",
    minDate: "today",
    onChange: function(selectedDates, dateStr, instance) {
        if (dateStr) {
            fromPicker.set('maxDate', dateStr);
        }
        calculatePrice();
    },
    placeholder: "Select date"
});

function calculatePrice() {
    const from = document.getElementById('rentalFrom').value;
    const to = document.getElementById('rentalTo').value;
    if (!from || !to) return;
    
    const fromDate = new Date(from);
    const toDate = new Date(to);
    
    if (toDate <= fromDate) {
        showToast('Return date must be after pickup date');
        toPicker.clear();
        return;
    }
    
    const days = Math.ceil((toDate - fromDate) / (1000 * 60 * 60 * 24));
    const rentalCost = days * pricePerDay;
    
    document.getElementById('calcDays').textContent = days;
    document.getElementById('calcRental').textContent = '₹' + rentalCost.toLocaleString('en-IN');
    document.getElementById('calcTotal').textContent = '₹' + (rentalCost + depositAmt).toLocaleString('en-IN');
    document.getElementById('priceCalc').style.display = 'block';
}

function addToCart(sareeId) {
    const from = document.getElementById('rentalFrom').value;
    const to = document.getElementById('rentalTo').value;
    if (!from || !to) {
        showToast('Please select rental dates first');
        return;
    }
    fetch('/vastra/ajax/add-to-cart.php', {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify({ saree_id: sareeId, from, to })
    })
    .then(r => r.json())
    .then(data => {
        if (data.success) {
            showToast('Added to cart! 🛒');
            if (typeof updateCartCount === 'function') updateCartCount();
        } else {
            showToast('Failed to add to cart');
        }
    });
}

function bookNow(sareeId) {
    const from = document.getElementById('rentalFrom').value;
    const to = document.getElementById('rentalTo').value;
    if (!from || !to) {
        showToast('Please select rental dates first');
        return;
    }
    window.location.href = `/vastra/checkout.php?saree_id=${sareeId}&from=${from}&to=${to}`;
}

function toggleWishlist(sareeId) {
    fetch('/vastra/ajax/toggle-wishlist.php', {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify({ saree_id: sareeId })
    })
    .then(r => r.json())
    .then(data => {
        if (data.success) {
            const btn = document.getElementById('wishlistBtn');
            if (data.wishlisted) {
                btn.innerHTML = '❤️';
                btn.classList.add('wishlisted');
            } else {
                btn.innerHTML = '♡';
                btn.classList.remove('wishlisted');
            }
            showToast(data.message);
        }
    });
}

function openReviewModal() { document.getElementById('reviewModal').classList.add('show'); }
function closeReviewModal() { document.getElementById('reviewModal').classList.remove('show'); }
document.getElementById('reviewModal').addEventListener('click', function(e) { if (e.target === this) closeReviewModal(); });

let currentRating = 0;
function setRating(val) { currentRating = val; document.getElementById('selectedRating').value = val; updateStars(val); }
function hoverRating(val) { updateStars(val); }
function resetHover() { updateStars(currentRating); }
function updateStars(val) { document.querySelectorAll('.star').forEach(s => { s.classList.toggle('active', parseInt(s.dataset.val) <= val); }); }

function submitReview(sareeId) {
    const rentalId = document.getElementById('rentalSelect').value;
    const rating = parseInt(document.getElementById('selectedRating').value);
    const reviewText = document.getElementById('reviewText').value.trim();
    if (!rentalId) { showToast('Select a rental'); return; }
    if (!rating) { showToast('Select a rating'); return; }
    fetch('/vastra/ajax/submit-review.php', {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify({ saree_id: sareeId, rental_id: rentalId, rating, review_text: reviewText })
    })
    .then(r => r.json())
    .then(data => {
        if (data.success) {
            showToast('Review submitted! ⭐');
            closeReviewModal();
            setTimeout(() => location.reload(), 1000);
        } else {
            showToast('Failed to submit review');
        }
    });
}
</script>
</body>
</html>