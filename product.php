<?php
require_once 'config/db.php';
require_once 'config/app.php';
require_once 'includes/auth.php';

$id = (int)($_GET['id'] ?? 0);
if (!$id) {
    header('Location: ' . url('browse.php'));
    exit;
}

$stmt = $pdo->prepare("SELECT * FROM sarees WHERE id = ? AND available = 1");
$stmt->execute([$id]);
$saree = $stmt->fetch();

if (!$saree) {
    header('Location: ' . url('browse.php'));
    exit;
}

// Wishlist status
$isWishlisted = false;
if (isLoggedIn()) {
    $stmt = $pdo->prepare("SELECT id FROM wishlist WHERE user_id = ? AND saree_id = ?");
    $stmt->execute([$_SESSION['user_id'], $id]);
    $isWishlisted = $stmt->fetch() ? true : false;
}

// Reviews - with error handling if table doesn't exist
$reviews = [];
$avgRating = 0;
try {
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
} catch (PDOException $e) {
    // Reviews table might not exist yet, silently handle
    error_log("Reviews table error: " . $e->getMessage());
}

// Check if this user has a completed rental of this saree that hasn't been reviewed yet
$eligibleRentalId = null;
if (isLoggedIn()) {
    try {
        $stmt = $pdo->prepare("
            SELECT r.id FROM rentals r
            WHERE r.user_id = ? AND r.saree_id = ? AND r.status = 'completed'
            AND r.id NOT IN (
                SELECT rental_id FROM reviews WHERE user_id = ? AND rental_id IS NOT NULL
            )
            ORDER BY r.created_at DESC LIMIT 1
        ");
        $stmt->execute([$_SESSION['user_id'], $id, $_SESSION['user_id']]);
        $eligibleRentalId = $stmt->fetchColumn() ?: null;
    } catch (PDOException $e) {
        error_log("Eligible rental check error: " . $e->getMessage());
    }
}

// Related products — ML-backed with automatic fallback to the
// original rule-based query if the Python service is unavailable.
require_once 'includes/ml_recommender.php';
$mlResult = getMLRecommendations(['occasion' => $saree['occasion']], $id, 4);
$mlReasonsBySareeId = [];
foreach ($mlResult['items'] as $item) {
    $mlReasonsBySareeId[$item['saree_id']] = $item;
}
$relatedIds = array_column($mlResult['items'], 'saree_id');

if (!empty($relatedIds)) {
    $placeholders = implode(',', array_fill(0, count($relatedIds), '?'));
    $stmt = $pdo->prepare("SELECT * FROM sarees WHERE id IN ($placeholders) AND available = 1");
    $stmt->execute($relatedIds);
    $fetchedById = [];
    foreach ($stmt->fetchAll() as $row) {
        $fetchedById[$row['id']] = $row;
    }
    // Preserve the ML-ranked order — SQL's IN() does not guarantee it.
    $relatedProducts = [];
    foreach ($relatedIds as $rid) {
        if (isset($fetchedById[$rid])) {
            $relatedProducts[] = $fetchedById[$rid];
        }
    }
} else {
    $relatedProducts = [];
}

$occasionPhotoMap = [
    'Wedding'   => 'photo-1610189844775-fab9c70b3406',
    'Festival'  => 'photo-1583391733956-6c78276477e2',
    'Party'     => 'photo-1583391733981-8498408b5e3b',
    'Reception' => 'photo-1610189025418-6c78276477e2',
    'Sangeet'   => 'photo-1606760227091-3dd870d97f81',
    'Casual'    => 'photo-1610189349520-689b8a6cb6cb',
];
$defaultPhotoId = 'photo-1610189349520-689b8a6cb6cb';

// Get image URL
function getProductImage($saree) {
    $img = $saree['image'] ?? '';
    $occasionMap = [
        'Wedding' => 'photo-1610189844775-fab9c70b3406',
        'Festival' => 'photo-1583391733956-6c78276477e2',
        'Party' => 'photo-1583391733981-8498408b5e3b',
        'Reception' => 'photo-1610189025418-6c78276477e2',
        'Sangeet' => 'photo-1606760227091-3dd870d97f81',
        'Casual' => 'photo-1610189349520-689b8a6cb6cb',
    ];
    
    if (!empty($img)) {
        if (str_starts_with($img, 'http://') || str_starts_with($img, 'https://')) {
            return $img;
        }
        $uploadPath = __DIR__ . '/uploads/sarees/' . $img;
        if (file_exists($uploadPath)) {
            return url('uploads/sarees/') . $img;
        }
    }
    
    $photoId = $occasionMap[$saree['occasion'] ?? ''] ?? 'photo-1610189349520-689b8a6cb6cb';
    return 'https://images.unsplash.com/' . $photoId . '?w=900&q=85';
}

$src = getProductImage($saree);

// ── SEO Meta ──
$metaDesc = !empty($saree['description'])
    ? trim(preg_replace('/\s+/', ' ', strip_tags($saree['description'])))
    : "Rent the {$saree['name']} — a {$saree['fabric']} saree in {$saree['color']}, perfect for {$saree['occasion']}. Starting at ₹" . number_format($saree['price_per_day']) . "/day on VASTRA.";
$metaDesc = mb_substr($metaDesc, 0, 160);

$absoluteImg  = str_starts_with($src, 'http') ? $src : SITE_URL . $src;
$canonicalUrl = SITE_URL . '/product.php?id=' . $saree['id'];
$pageTitle    = $saree['name'] . ' — VASTRA™';

$productSchema = [
    '@context'    => 'https://schema.org',
    '@type'       => 'Product',
    'name'        => $saree['name'],
    'image'       => [$absoluteImg],
    'description' => $metaDesc,
    'sku'         => (string)$saree['id'],
    'brand'       => ['@type' => 'Brand', 'name' => 'VASTRA'],
    'offers'      => [
        '@type'         => 'Offer',
        'url'           => $canonicalUrl,
        'priceCurrency' => 'INR',
        'price'         => (string)$saree['price_per_day'],
        'availability'  => !empty($saree['available']) ? 'https://schema.org/InStock' : 'https://schema.org/OutOfStock',
    ],
];
if (!empty($reviews)) {
    $productSchema['aggregateRating'] = [
        '@type'      => 'AggregateRating',
        'ratingValue' => round($avgRating, 1),
        'reviewCount' => count($reviews),
    ];
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= htmlspecialchars($pageTitle) ?></title>
    <meta name="description" content="<?= htmlspecialchars($metaDesc) ?>">
    <link rel="canonical" href="<?= htmlspecialchars($canonicalUrl) ?>">

    <meta property="og:type" content="product">
    <meta property="og:title" content="<?= htmlspecialchars($pageTitle) ?>">
    <meta property="og:description" content="<?= htmlspecialchars($metaDesc) ?>">
    <meta property="og:image" content="<?= htmlspecialchars($absoluteImg) ?>">
    <meta property="og:url" content="<?= htmlspecialchars($canonicalUrl) ?>">
    <meta property="og:site_name" content="VASTRA">
    <meta property="product:price:amount" content="<?= htmlspecialchars($saree['price_per_day']) ?>">
    <meta property="product:price:currency" content="INR">

    <meta name="twitter:card" content="summary_large_image">
    <meta name="twitter:title" content="<?= htmlspecialchars($pageTitle) ?>">
    <meta name="twitter:description" content="<?= htmlspecialchars($metaDesc) ?>">
    <meta name="twitter:image" content="<?= htmlspecialchars($absoluteImg) ?>">

    <script type="application/ld+json"><?= json_encode($productSchema, JSON_UNESCAPED_SLASHES) ?></script>

    <link rel="icon" type="image/svg+xml" href="<?= asset("favicon.svg") ?>">
    <link href="https://fonts.googleapis.com/css2?family=Playfair+Display:ital,wght@0,400;0,500;0,600;0,700;1,400&family=DM+Sans:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="<?= url("css/style.css") ?>">
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }
        
        body {
            font-family: 'DM Sans', sans-serif;
            background: #FAF8F5;
            color: #1A1A1A;
        }
        
        .product-wrap {
            max-width: 1200px;
            margin: 0 auto;
            padding: 32px 24px 60px;
        }
        
        /* ── BREADCRUMB ── */
        .breadcrumb {
            display: flex;
            align-items: center;
            gap: 8px;
            font-size: 13px;
            color: #8A7A6A;
            margin-bottom: 24px;
        }
        .breadcrumb a {
            color: #6B1F2A;
            text-decoration: none;
            transition: color 0.2s;
        }
        .breadcrumb a:hover {
            color: #C9A84C;
        }
        .breadcrumb .sep {
            color: #C9A84C;
        }
        
        /* ── LAYOUT ── */
        .product-layout {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 60px;
            align-items: stretch;
        }
        
        /* ── IMAGE ── */
        .product-image {
            background: #F5F0EA;
            border-radius: 12px;
            overflow: hidden;
            border: 1px solid #E8E2DA;
            height: 100%;
            min-height: 520px;
            position: relative;
            cursor: pointer;
        }
        .product-image img {
            width: 100%;
            height: 100%;
            object-fit: cover;
            display: block;
        }
        
        /* ── ZOOM OVERLAY (Full-screen lightbox) ── */
        .zoom-overlay {
            position: fixed;
            inset: 0;
            background: rgba(0, 0, 0, 0.92);
            z-index: 9999;
            display: none;
            align-items: center;
            justify-content: center;
            backdrop-filter: blur(8px);
            -webkit-backdrop-filter: blur(8px);
            animation: zoomFadeIn 0.3s ease;
            overflow: hidden;
        }
        .zoom-overlay.active {
            display: flex !important;
        }
        
        @keyframes zoomFadeIn {
            from {
                opacity: 0;
                transform: scale(0.95);
            }
            to {
                opacity: 1;
                transform: scale(1);
            }
        }
        
        .zoom-overlay-inner {
            position: relative;
            width: 90vw;
            height: 90vh;
            display: flex;
            align-items: center;
            justify-content: center;
            overflow: hidden;
            touch-action: none;
        }
        
        .zoom-overlay-inner img {
            max-width: 90vw;
            max-height: 85vh;
            object-fit: contain;
            border-radius: 8px;
            box-shadow: 0 20px 60px rgba(0,0,0,0.6);
            animation: zoomImageIn 0.4s ease;
            transition: transform 0.1s ease;
            transform-origin: center center;
            user-select: none;
            -webkit-user-select: none;
            will-change: transform;
        }
        
        @keyframes zoomImageIn {
            from {
                opacity: 0;
                transform: scale(0.8);
            }
            to {
                opacity: 1;
                transform: scale(1);
            }
        }
        
        .zoom-close-btn {
            position: absolute;
            top: 20px;
            right: 20px;
            width: 44px;
            height: 44px;
            border-radius: 50%;
            background: rgba(255,255,255,0.15);
            border: 1px solid rgba(255,255,255,0.3);
            color: #fff;
            font-size: 20px;
            cursor: pointer;
            transition: all 0.25s ease;
            display: flex;
            align-items: center;
            justify-content: center;
            backdrop-filter: blur(4px);
            -webkit-backdrop-filter: blur(4px);
            z-index: 10;
        }
        .zoom-close-btn:hover {
            background: rgba(255,255,255,0.25);
            transform: rotate(90deg);
            border-color: rgba(255,255,255,0.6);
        }
        
        .zoom-controls {
            position: absolute;
            bottom: 30px;
            left: 50%;
            transform: translateX(-50%);
            display: flex;
            align-items: center;
            gap: 16px;
            background: rgba(0,0,0,0.5);
            padding: 10px 20px;
            border-radius: 30px;
            backdrop-filter: blur(8px);
            -webkit-backdrop-filter: blur(8px);
            border: 1px solid rgba(255,255,255,0.1);
        }
        
        .zoom-control-btn {
            width: 36px;
            height: 36px;
            border-radius: 50%;
            background: rgba(255,255,255,0.1);
            border: 1px solid rgba(255,255,255,0.2);
            color: #fff;
            font-size: 16px;
            cursor: pointer;
            transition: all 0.2s ease;
            display: flex;
            align-items: center;
            justify-content: center;
        }
        .zoom-control-btn:hover {
            background: rgba(255,255,255,0.2);
            transform: scale(1.05);
        }
        
        .zoom-level {
            color: rgba(255,255,255,0.8);
            font-size: 13px;
            font-weight: 500;
            min-width: 50px;
            text-align: center;
        }
        
        .zoom-info-bar {
            color: rgba(255,255,255,0.5);
            font-size: 11px;
            letter-spacing: 0.5px;
            white-space: nowrap;
        }
        
        .zoom-hint {
            position: absolute;
            bottom: 20px;
            right: 20px;
            background: rgba(0,0,0,0.6);
            color: rgba(255,255,255,0.8);
            font-size: 11px;
            padding: 6px 14px;
            border-radius: 20px;
            backdrop-filter: blur(4px);
            -webkit-backdrop-filter: blur(4px);
            pointer-events: none;
            opacity: 0;
            transition: opacity 0.4s ease;
        }
        .product-image:hover .zoom-hint {
            opacity: 1;
        }
        
        .product-badge {
            position: absolute;
            top: 16px;
            left: 16px;
            padding: 4px 14px;
            font-size: 10px;
            font-weight: 700;
            letter-spacing: 1px;
            text-transform: uppercase;
            background: #6B1F2A;
            color: #C9A84C;
            border-radius: 30px;
            z-index: 2;
        }
        
        /* Zoom icon on image */
        .zoom-icon-overlay {
            position: absolute;
            bottom: 20px;
            right: 20px;
            width: 44px;
            height: 44px;
            border-radius: 50%;
            background: rgba(255,255,255,0.92);
            border: none;
            cursor: pointer;
            font-size: 18px;
            display: flex;
            align-items: center;
            justify-content: center;
            transition: all 0.3s ease;
            box-shadow: 0 4px 16px rgba(0,0,0,0.12);
            z-index: 2;
            color: #1A1A1A;
        }
        .zoom-icon-overlay:hover {
            background: #fff;
            transform: scale(1.08);
            box-shadow: 0 6px 24px rgba(0,0,0,0.18);
        }
        
        /* ── DETAILS ── */
        .product-details {
            padding: 0;
            display: flex;
            flex-direction: column;
            justify-content: flex-start;
        }
        
        .product-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 8px;
        }
        .product-occasion {
            font-size: 12px;
            font-weight: 500;
            color: #8A7A6A;
            background: #F5F0EA;
            padding: 4px 14px;
            border-radius: 20px;
        }
        
        .wishlist-btn {
            background: none;
            border: none;
            font-size: 22px;
            cursor: pointer;
            transition: transform 0.2s;
            color: #1A1A1A;
            padding: 0;
        }
        .wishlist-btn:hover {
            transform: scale(1.1);
        }
        .wishlist-btn.wishlisted {
            color: #e53e3e;
        }
        
        .product-name {
            font-family: 'Playfair Display', serif;
            font-size: 28px;
            font-weight: 600;
            color: #1A1A1A;
            margin-bottom: 4px;
        }
        .product-sub {
            font-size: 14px;
            color: #8A7A6A;
            margin-bottom: 16px;
        }
        
        .product-rating {
            display: flex;
            align-items: center;
            gap: 8px;
            margin-bottom: 16px;
        }
        .rating-stars {
            color: #C9A84C;
            font-size: 14px;
        }
        .rating-count {
            font-size: 13px;
            color: #8A7A6A;
        }
        
        .product-price-main {
            font-family: 'Playfair Display', serif;
            font-size: 32px;
            font-weight: 700;
            color: #6B1F2A;
            margin-bottom: 4px;
        }
        .product-price-sub {
            font-size: 14px;
            color: #8A7A6A;
            margin-bottom: 16px;
        }
        .product-deposit {
            font-size: 14px;
            color: #8A7A6A;
            margin-bottom: 20px;
        }
        .product-deposit strong {
            color: #166534;
        }
        
        .product-description {
            font-size: 14px;
            color: #6A5A4A;
            line-height: 1.8;
            margin-bottom: 24px;
            border-top: 1px solid #EDE5DB;
            padding-top: 20px;
        }
        
        /* ── RENTAL DURATION ── */
        .rental-duration {
            margin-bottom: 20px;
        }
        .rental-duration label {
            font-size: 13px;
            font-weight: 600;
            color: #1A1A1A;
            display: block;
            margin-bottom: 8px;
        }
        .duration-options {
            display: flex;
            gap: 8px;
            flex-wrap: wrap;
        }
        .duration-btn {
            padding: 8px 20px;
            border: 1.5px solid #E8E2DA;
            border-radius: 8px;
            background: #fff;
            font-size: 13px;
            font-weight: 500;
            color: #4A3A2A;
            cursor: pointer;
            transition: all 0.2s;
        }
        .duration-btn:hover {
            border-color: #C9A84C;
        }
        .duration-btn.active {
            border-color: #6B1F2A;
            background: #6B1F2A;
            color: #fff;
        }
        
        /* ── QUANTITY ── */
        .quantity-section {
            margin-bottom: 20px;
        }
        .quantity-section label {
            font-size: 13px;
            font-weight: 600;
            color: #1A1A1A;
            display: block;
            margin-bottom: 8px;
        }
        .quantity-control {
            display: flex;
            align-items: center;
            gap: 12px;
        }
        .qty-btn {
            width: 36px;
            height: 36px;
            border: 1.5px solid #E8E2DA;
            border-radius: 8px;
            background: #fff;
            font-size: 18px;
            font-weight: 300;
            cursor: pointer;
            transition: all 0.2s;
            display: flex;
            align-items: center;
            justify-content: center;
            color: #1A1A1A;
        }
        .qty-btn:hover {
            border-color: #C9A84C;
        }
        .qty-value {
            font-size: 16px;
            font-weight: 600;
            min-width: 30px;
            text-align: center;
            color: #1A1A1A;
        }
        
        /* ── PRICE BREAKDOWN ── */
        .price-breakdown {
            background: #F5F0EA;
            border-radius: 12px;
            padding: 16px 20px;
            margin-bottom: 20px;
            border: 1px solid #EDE5DB;
        }
        .breakdown-row {
            display: flex;
            justify-content: space-between;
            padding: 8px 0;
            font-size: 14px;
            color: #4A3A2A;
        }
        .breakdown-row.total {
            font-weight: 700;
            font-size: 18px;
            color: #6B1F2A;
            border-top: 1px solid #EDE5DB;
            margin-top: 4px;
            padding-top: 12px;
        }
        .breakdown-row .deposit-label {
            color: #8A7A6A;
        }
        
        /* ── ADD TO CART ── */
        .add-to-cart-btn {
            width: 100%;
            padding: 14px;
            background: #6B1F2A;
            color: #fff;
            border: none;
            border-radius: 8px;
            font-size: 15px;
            font-weight: 600;
            font-family: 'DM Sans', sans-serif;
            cursor: pointer;
            transition: all 0.2s;
            margin-top: auto;
        }
        .add-to-cart-btn:hover {
            background: #4A1520;
            transform: translateY(-2px);
            box-shadow: 0 8px 24px rgba(107,31,42,0.15);
        }
        .add-to-cart-btn:disabled {
            opacity: 0.7;
            cursor: not-allowed;
            transform: none;
        }
        
        /* ── TRUST BADGES ── */
        .trust-row {
            display: flex;
            gap: 20px;
            margin-top: 16px;
            flex-wrap: wrap;
            padding-top: 16px;
            border-top: 1px solid #EDE5DB;
        }
        .trust-item {
            display: flex;
            align-items: center;
            gap: 8px;
            font-size: 12px;
            color: #6A5A4A;
        }
        .trust-item .icon {
            width: 20px;
            height: 20px;
            display: flex;
            align-items: center;
            justify-content: center;
            color: #C9A84C;
            flex-shrink: 0;
        }
        .trust-item .text {
            font-weight: 500;
        }
        .trust-item .text small {
            font-weight: 400;
            color: #8A7A6A;
            display: block;
            font-size: 10px;
        }
        
        /* ── RELATED ── */
        .related-section {
            margin-top: 60px;
            padding-top: 40px;
            border-top: 1px solid #EDE5DB;
        }
        .related-title {
            font-family: 'Playfair Display', serif;
            font-size: 22px;
            color: #1A1A1A;
            text-align: center;
            margin-bottom: 24px;
        }
        .related-grid {
            display: grid;
            grid-template-columns: repeat(4, 1fr);
            gap: 20px;
        }
        .related-card {
            background: #fff;
            border: 1px solid #EDE5DB;
            border-radius: 8px;
            overflow: hidden;
            text-decoration: none;
            color: inherit;
            transition: all 0.2s;
        }
        .related-card:hover {
            transform: translateY(-4px);
            border-color: #C9A84C;
            box-shadow: 0 8px 24px rgba(0,0,0,0.04);
        }
        .related-card img {
            width: 100%;
            height: 200px;
            object-fit: cover;
            background: #F5F0EA;
        }
        .related-info {
            padding: 12px 14px;
        }
        .related-name {
            font-family: 'Playfair Display', serif;
            font-size: 13px;
            font-weight: 500;
            color: #1A1A1A;
        }
        .related-price {
            font-size: 15px;
            font-weight: 700;
            color: #6B1F2A;
        }
        .related-price small {
            font-size: 10px;
            font-weight: 400;
            color: #8A7A6A;
        }
        .related-why {
            font-size: 10.5px;
            color: #8A7A6A;
            margin-top: 4px;
            font-style: italic;
            line-height: 1.3;
            overflow: hidden;
            text-overflow: ellipsis;
            white-space: nowrap;
        }

        /* Scroll-reveal for "You May Also Like" — same calm motion as browse/homepage */
        .fade-in {
            opacity: 0;
            transform: translateY(24px);
            transition: opacity 0.7s ease, transform 0.7s ease;
        }
        .fade-in.visible {
            opacity: 1;
            transform: none;
        }
        .fade-in-delay-1 { transition-delay: 0.05s; }
        .fade-in-delay-2 { transition-delay: 0.12s; }
        .fade-in-delay-3 { transition-delay: 0.19s; }
        .fade-in-delay-4 { transition-delay: 0.26s; }
        @media (prefers-reduced-motion: reduce) {
            .fade-in { opacity: 1 !important; transform: none !important; transition: none !important; }
        }

        /* ── REVIEWS ── */
        .reviews-section {
            margin-top: 50px;
            padding-top: 36px;
            border-top: 1px solid #EDE5DB;
        }
        .reviews-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            flex-wrap: wrap;
            gap: 12px;
            margin-bottom: 20px;
        }
        .write-review-btn {
            padding: 10px 22px;
            background: #6B1F2A;
            color: #fff;
            border: none;
            border-radius: 8px;
            font-size: 13px;
            font-weight: 600;
            font-family: 'DM Sans', sans-serif;
            cursor: pointer;
            text-decoration: none;
            display: inline-block;
            transition: background 0.2s;
        }
        .write-review-btn:hover { background: #4A1520; }
        .no-reviews {
            color: #8A7A6A;
            font-size: 14px;
        }
        .reviews-list {
            display: flex;
            flex-direction: column;
            gap: 14px;
        }
        .review-card {
            border: 1px solid #EDE5DB;
            border-radius: 10px;
            padding: 16px 20px;
            background: #fff;
        }
        .review-top {
            display: flex;
            justify-content: space-between;
            align-items: center;
            gap: 12px;
            margin-bottom: 6px;
        }
        .review-top strong {
            font-size: 14px;
            color: #1A1A1A;
        }
        .review-stars {
            color: #C9A84C;
            font-size: 14px;
            white-space: nowrap;
        }
        .review-text {
            font-size: 13.5px;
            color: #6A5A4A;
            line-height: 1.6;
            margin-bottom: 6px;
        }
        .review-date {
            font-size: 11px;
            color: #AAA;
        }

        /* ── REVIEW MODAL ── */
        .review-modal-backdrop {
            display: none;
            position: fixed;
            inset: 0;
            background: rgba(26,10,14,0.55);
            z-index: 9999;
            align-items: center;
            justify-content: center;
            padding: 20px;
        }
        .review-modal-backdrop.show { display: flex; }
        .review-modal-box {
            background: #fff;
            border-radius: 14px;
            padding: 28px;
            max-width: 420px;
            width: 100%;
            position: relative;
        }
        .review-modal-box h3 {
            font-family: 'Playfair Display', serif;
            font-size: 19px;
            color: #1A1A1A;
            margin-bottom: 16px;
        }
        .review-modal-close {
            position: absolute;
            top: 14px; right: 16px;
            background: none;
            border: none;
            font-size: 22px;
            color: #999;
            cursor: pointer;
            line-height: 1;
        }
        .star-picker {
            font-size: 30px;
            color: #DDD;
            margin-bottom: 16px;
            cursor: pointer;
            letter-spacing: 4px;
        }
        .star-picker span { transition: color 0.15s; }
        #reviewText {
            width: 100%;
            min-height: 90px;
            padding: 12px 14px;
            border: 1.5px solid #E8E2DA;
            border-radius: 8px;
            font-family: 'DM Sans', sans-serif;
            font-size: 13.5px;
            resize: vertical;
            margin-bottom: 18px;
        }
        #reviewText:focus { outline: none; border-color: #C9A84C; }
        .review-modal-actions {
            display: flex;
            gap: 10px;
        }
        .review-modal-actions button {
            flex: 1;
            padding: 11px;
            border: none;
            border-radius: 8px;
            font-size: 13px;
            font-weight: 600;
            font-family: 'DM Sans', sans-serif;
            cursor: pointer;
        }
        .btn-cancel {
            background: #F5F0EA;
            color: #4A3A2A;
        }
        .btn-submit {
            background: #6B1F2A;
            color: #fff;
        }
        .btn-submit:hover { background: #4A1520; }

        /* ── RESPONSIVE ── */
        @media (max-width: 992px) {
            .product-layout {
                grid-template-columns: 1fr;
                gap: 32px;
            }
            .product-image {
                height: 420px;
                min-height: auto;
            }
            .related-grid {
                grid-template-columns: repeat(2, 1fr);
            }
            .add-to-cart-btn {
                margin-top: 0;
            }
        }
        
        @media (max-width: 768px) {
            .product-wrap {
                padding: 20px 16px 40px;
            }
            .product-image {
                height: 340px;
            }
            .product-name {
                font-size: 22px;
            }
            .product-price-main {
                font-size: 26px;
            }
            .related-grid {
                grid-template-columns: 1fr 1fr;
                gap: 12px;
            }
            .duration-btn {
                padding: 6px 14px;
                font-size: 12px;
            }
            .trust-row {
                gap: 12px;
            }
            .zoom-hint {
                display: none;
            }
            .zoom-controls {
                padding: 8px 14px;
                gap: 12px;
            }
            .zoom-control-btn {
                width: 30px;
                height: 30px;
                font-size: 14px;
            }
            .zoom-level {
                font-size: 12px;
                min-width: 40px;
            }
            .zoom-close-btn {
                top: 12px;
                right: 12px;
                width: 38px;
                height: 38px;
                font-size: 17px;
            }
        }
        
        @media (max-width: 480px) {
            .product-wrap {
                padding: 16px 12px 32px;
            }
            .product-image {
                height: 260px;
            }
            .product-name {
                font-size: 18px;
            }
            .product-price-main {
                font-size: 22px;
            }
            .related-grid {
                grid-template-columns: 1fr;
            }
            .duration-btn {
                flex: 1;
                text-align: center;
                min-width: 60px;
            }
            .price-breakdown {
                padding: 12px 16px;
            }
            .trust-row {
                gap: 8px;
                flex-direction: column;
                align-items: flex-start;
            }
            .trust-item .text small {
                display: inline;
            }
            .zoom-controls {
                padding: 6px 12px;
                gap: 8px;
                bottom: 20px;
            }
            .zoom-control-btn {
                width: 28px;
                height: 28px;
                font-size: 12px;
            }
            .zoom-level {
                font-size: 11px;
                min-width: 35px;
            }
        }
    </style>
</head>
<body>

<?php include 'includes/navbar.php'; ?>

<div class="product-wrap">

    <!-- ─── BREADCRUMB ─── -->
    <div class="breadcrumb">
        <a href="<?= url("index.php") ?>">Home</a>
        <span class="sep">›</span>
        <a href="<?= url("browse.php") ?>">Browse</a>
        <span class="sep">›</span>
        <span><?= htmlspecialchars($saree['name']) ?></span>
    </div>

    <div class="product-layout">

        <!-- ─── LEFT: IMAGE ─── -->
        <div class="product-image" id="productImageBox" onclick="openZoom()">
            <?php if ($saree['badge']): ?>
                <span class="product-badge"><?= htmlspecialchars($saree['badge']) ?></span>
            <?php endif; ?>
            
            <img id="productMainImg" src="<?= htmlspecialchars($src) ?>" alt="<?= htmlspecialchars($saree['name']) ?>" loading="lazy" onerror="this.style.display='none';this.parentElement.style.background='#F5F0EA';this.insertAdjacentHTML('afterend','<div style=\'position:absolute;inset:0;display:flex;align-items:center;justify-content:center;font-size:4rem;color:#C9A84C;background:#F5F0EA;\'>🥻</div>')">
            
            <!-- Zoom button -->
            <button class="zoom-icon-overlay" onclick="event.stopPropagation(); openZoom();" aria-label="Zoom in">
                <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round">
                    <circle cx="11" cy="11" r="8"/>
                    <path d="M21 21l-4.35-4.35"/>
                    <path d="M11 8v6"/>
                    <path d="M8 11h6"/>
                </svg>
            </button>
            
            <div class="zoom-hint">🔍 Click to zoom</div>
        </div>

        <!-- ─── RIGHT: DETAILS ─── -->
        <div class="product-details">

            <div class="product-header">
                <span class="product-occasion"><?= htmlspecialchars($saree['occasion']) ?></span>
                <button class="wishlist-btn <?= $isWishlisted ? 'wishlisted' : '' ?>" onclick="toggleWishlist(<?= $saree['id'] ?>)">
                    <?= $isWishlisted ? '❤️' : '♡' ?>
                </button>
            </div>

            <h1 class="product-name"><?= htmlspecialchars($saree['name']) ?></h1>
            <div class="product-sub"><?= htmlspecialchars($saree['fabric']) ?></div>

            <?php if (!empty($reviews)): ?>
                <div class="product-rating">
                    <span class="rating-stars"><?php for ($s = 1; $s <= 5; $s++): ?><?= $s <= round($avgRating) ? '★' : '☆' ?><?php endfor; ?></span>
                    <span class="rating-count">(<?= count($reviews) ?> reviews)</span>
                </div>
            <?php endif; ?>

            <div class="product-price-main">₹<?= number_format($saree['price_per_day']) ?></div>
            <div class="product-price-sub">per day rental</div>
            <div class="product-deposit">Refundable deposit: <strong>₹<?= number_format($saree['deposit_amount']) ?></strong></div>

            <p class="product-description"><?= htmlspecialchars($saree['description'] ?: 'Experience the elegance of this premium saree.') ?></p>

            <!-- ─── RENTAL DURATION ─── -->
            <div class="rental-duration">
                <label>Rental Duration</label>
                <div class="duration-options" id="durationOptions">
                    <button class="duration-btn" data-days="2">2 Days</button>
                    <button class="duration-btn active" data-days="3">3 Days</button>
                    <button class="duration-btn" data-days="5">5 Days</button>
                    <button class="duration-btn" data-days="7">7 Days</button>
                </div>
            </div>

            <!-- ─── QUANTITY ─── -->
            <div class="quantity-section">
                <label>Quantity</label>
                <div class="quantity-control">
                    <button class="qty-btn" onclick="updateQuantity(-1)">−</button>
                    <span class="qty-value" id="qtyValue">1</span>
                    <button class="qty-btn" onclick="updateQuantity(1)">+</button>
                </div>
            </div>

            <!-- ─── PRICE BREAKDOWN ─── -->
            <div class="price-breakdown" id="priceBreakdown">
                <div class="breakdown-row">
                    <span>Rental (<span id="displayDays">3</span> days × <span id="displayQty">1</span>)</span>
                    <span>₹<span id="rentalTotal"><?= number_format($saree['price_per_day'] * 3) ?></span></span>
                </div>
                <div class="breakdown-row">
                    <span class="deposit-label">+ Refundable deposit</span>
                    <span>₹<?= number_format($saree['deposit_amount']) ?></span>
                </div>
                <div class="breakdown-row total">
                    <span>Total</span>
                    <span>₹<span id="grandTotal"><?= number_format(($saree['price_per_day'] * 3) + $saree['deposit_amount']) ?></span></span>
                </div>
            </div>

            <!-- ─── ADD TO CART ─── -->
            <button class="add-to-cart-btn" onclick="addToCart()">Add to Cart</button>

            <!-- ─── TRUST BADGES ─── -->
            <div class="trust-row">
                <div class="trust-item">
                    <span class="icon">
                        <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8">
                            <path d="M20 8h-3V4H3c-1.1 0-2 .9-2 2v11h2c0 1.66 1.34 3 3 3s3-1.34 3-3h6c0 1.66 1.34 3 3 3s3-1.34 3-3h2v-5l-3-4z"/>
                            <circle cx="6" cy="18" r="1.5"/>
                            <circle cx="18" cy="18" r="1.5"/>
                            <path d="M15 8h5l2 4"/>
                        </svg>
                    </span>
                    <div class="text">
                        Free Delivery
                        <small>on orders above ₹999</small>
                    </div>
                </div>
                <div class="trust-item">
                    <span class="icon">
                        <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8">
                            <path d="M3 6a3 3 0 013-3h12a3 3 0 013 3v3a3 3 0 01-3 3H6a3 3 0 01-3-3V6z"/>
                            <path d="M3 15a3 3 0 013-3h3v6a3 3 0 01-3 3H6a3 3 0 01-3-3v-3z"/>
                            <path d="M9 12v6"/>
                        </svg>
                    </span>
                    <div class="text">
                        Easy Returns
                        <small>24-hour return window</small>
                    </div>
                </div>
                <div class="trust-item">
                    <span class="icon">
                        <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8">
                            <circle cx="12" cy="12" r="10"/>
                            <path d="M4.93 4.93l4.24 4.24"/>
                            <path d="M14.83 14.83l4.24 4.24"/>
                            <path d="M4.93 19.07l4.24-4.24"/>
                            <path d="M14.83 9.17l4.24-4.24"/>
                            <path d="M12 2v20"/>
                        </svg>
                    </span>
                    <div class="text">
                        Authentic &amp; Sanitized
                        <small>Professionally cleaned</small>
                    </div>
                </div>
            </div>

        </div>
    </div>

    <!-- ─── RELATED PRODUCTS ─── -->
    <?php if (!empty($relatedProducts)): ?>
    <section class="related-section">
        <h2 class="related-title fade-in">You May Also Like</h2>
        <div class="related-grid">
            <?php foreach ($relatedProducts as $i => $related):
                $relSrc = getProductImage($related);
                $relDelay = 'fade-in-delay-' . (($i % 4) + 1);
            ?>
            <a href="<?= url('product.php?id=' . ($related['id'])) ?>" class="related-card fade-in <?= $relDelay ?>">
                <img src="<?= htmlspecialchars($relSrc) ?>" alt="<?= htmlspecialchars($related['name']) ?>" loading="lazy" onerror="this.style.display='none';this.parentElement.style.background='#F5F0EA';this.insertAdjacentHTML('afterend','<div style=\'height:200px;display:flex;align-items:center;justify-content:center;font-size:3rem;color:#C9A84C;background:#F5F0EA;\'>🥻</div>')">
                <div class="related-info">
                    <div class="related-name"><?= htmlspecialchars($related['name']) ?></div>
                    <div class="related-price">₹<?= number_format($related['price_per_day']) ?><small>/day</small></div>
                    <?php if (isset($mlReasonsBySareeId[$related['id']])): ?>
                        <div class="related-why" title="<?= htmlspecialchars(implode('; ', $mlReasonsBySareeId[$related['id']]['reasons'])) ?>">
                            <?= htmlspecialchars($mlReasonsBySareeId[$related['id']]['reasons'][0] ?? '') ?>
                        </div>
                    <?php endif; ?>
                </div>
            </a>
            <?php endforeach; ?>
        </div>
    </section>
    <?php endif; ?>

    <!-- ─── REVIEWS SECTION ─── -->
    <section class="reviews-section">
        <div class="reviews-header">
            <h2 class="related-title" style="margin-bottom:0; text-align:left;">
                Customer Reviews<?= !empty($reviews) ? ' (' . count($reviews) . ')' : '' ?>
            </h2>
            <?php if (!isLoggedIn()): ?>
                <a href="<?= url('login.php') ?>" class="write-review-btn">Login to Review</a>
            <?php elseif ($eligibleRentalId): ?>
                <button type="button" class="write-review-btn" onclick="openReviewModal(<?= (int)$eligibleRentalId ?>)">Write a Review</button>
            <?php endif; ?>
        </div>

        <?php if (empty($reviews)): ?>
            <p class="no-reviews">No reviews yet. Be the first to review this saree.</p>
        <?php else: ?>
            <div class="reviews-list">
                <?php foreach ($reviews as $rev): ?>
                    <div class="review-card">
                        <div class="review-top">
                            <strong><?= htmlspecialchars($rev['reviewer_name']) ?></strong>
                            <span class="review-stars"><?php for ($s = 1; $s <= 5; $s++): ?><?= $s <= $rev['rating'] ? '★' : '☆' ?><?php endfor; ?></span>
                        </div>
                        <?php if (!empty($rev['review_text'])): ?>
                            <p class="review-text"><?= nl2br(htmlspecialchars($rev['review_text'])) ?></p>
                        <?php endif; ?>
                        <span class="review-date"><?= date('d M Y', strtotime($rev['created_at'])) ?></span>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </section>

</div>

<!-- ─── WRITE REVIEW MODAL ─── -->
<div id="reviewModal" class="review-modal-backdrop">
    <div class="review-modal-box">
        <button type="button" class="review-modal-close" onclick="closeReviewModal()" aria-label="Close">&times;</button>
        <h3>Write a Review</h3>
        <div id="starPicker" class="star-picker">
            <span data-val="1">★</span><span data-val="2">★</span><span data-val="3">★</span><span data-val="4">★</span><span data-val="5">★</span>
        </div>
        <textarea id="reviewText" placeholder="Share your experience with this saree..." maxlength="2000"></textarea>
        <div class="review-modal-actions">
            <button type="button" class="btn-cancel" onclick="closeReviewModal()">Cancel</button>
            <button type="button" class="btn-submit" onclick="submitReview(<?= (int)$saree['id'] ?>)">Submit Review</button>
        </div>
    </div>
</div>

<div class="zoom-overlay" id="zoomOverlay">
    <div class="zoom-overlay-inner" id="zoomInner">
        <img id="zoomOverlayImg" src="" alt="Zoom view">
        
        <button class="zoom-close-btn" onclick="closeZoom()" aria-label="Close zoom">
            ✕
        </button>
        
        <div class="zoom-controls">
            <button class="zoom-control-btn" onclick="zoomOut()" aria-label="Zoom out">−</button>
            <span class="zoom-level" id="zoomLevel">100%</span>
            <button class="zoom-control-btn" onclick="zoomIn()" aria-label="Zoom in">+</button>
            <button class="zoom-control-btn" onclick="resetZoom()" aria-label="Reset zoom" style="font-size:14px;">⟲</button>
        </div>
    </div>
</div>

<?php include 'includes/footer.php'; ?>
<div id="toast"></div>
<script>const SITE_URL = '<?= SITE_URL ?>';</script>
<script src="<?= url('js/main.js') ?>"></script>
<script>
// Zoom state
let currentZoom = 1;
const MIN_ZOOM = 0.5;
const MAX_ZOOM = 4;
const ZOOM_STEP = 0.25;

// Pan state
let isPanning = false;
let startX = 0;
let startY = 0;
let translateX = 0;
let translateY = 0;

// Make functions globally accessible
window.openZoom = function() {
    const img = document.getElementById('productMainImg');
    const overlay = document.getElementById('zoomOverlay');
    const overlayImg = document.getElementById('zoomOverlayImg');
    
    if (!img || !overlay || !overlayImg) {
        console.error('Zoom elements not found');
        return;
    }
    
    // Reset zoom state when opening
    currentZoom = 1;
    translateX = 0;
    translateY = 0;
    updateZoomTransform();
    
    // Use the highest quality image available
    let src = img.src;
    if (src.includes('unsplash.com')) {
        src = src.replace(/\?w=\d+/, '?w=1200&q=90');
    }
    
    overlayImg.src = src;
    overlay.classList.add('active');
    document.body.style.overflow = 'hidden';
    updateZoomLevelDisplay();
};

window.closeZoom = function() {
    const overlay = document.getElementById('zoomOverlay');
    if (overlay) {
        overlay.classList.remove('active');
        document.body.style.overflow = '';
        // Reset zoom when closing
        currentZoom = 1;
        translateX = 0;
        translateY = 0;
        updateZoomTransform();
    }
};

window.zoomIn = function() {
    if (currentZoom < MAX_ZOOM) {
        currentZoom = Math.min(currentZoom + ZOOM_STEP, MAX_ZOOM);
        updateZoomTransform();
        updateZoomLevelDisplay();
    }
};

window.zoomOut = function() {
    if (currentZoom > MIN_ZOOM) {
        currentZoom = Math.max(currentZoom - ZOOM_STEP, MIN_ZOOM);
        // Clamp translation when zooming out
        if (currentZoom <= 1) {
            translateX = 0;
            translateY = 0;
        }
        updateZoomTransform();
        updateZoomLevelDisplay();
    }
};

window.resetZoom = function() {
    currentZoom = 1;
    translateX = 0;
    translateY = 0;
    updateZoomTransform();
    updateZoomLevelDisplay();
};

function updateZoomTransform() {
    const img = document.getElementById('zoomOverlayImg');
    if (img) {
        img.style.transform = `scale(${currentZoom}) translate(${translateX / currentZoom}px, ${translateY / currentZoom}px)`;
        img.style.cursor = currentZoom > 1 ? 'grab' : 'default';
    }
}

function updateZoomLevelDisplay() {
    const display = document.getElementById('zoomLevel');
    if (display) {
        display.textContent = Math.round(currentZoom * 100) + '%';
    }
}

// Mouse wheel zoom
document.addEventListener('DOMContentLoaded', function() {
    const overlay = document.getElementById('zoomOverlay');
    const img = document.getElementById('zoomOverlayImg');
    
    if (overlay) {
        overlay.addEventListener('click', function(e) {
            if (e.target === this) {
                closeZoom();
            }
        });
        
        // Wheel zoom
        overlay.addEventListener('wheel', function(e) {
            e.preventDefault();
            if (e.deltaY < 0) {
                zoomIn();
            } else {
                zoomOut();
            }
        }, { passive: false });
    }
    
    if (img) {
        // Mouse drag pan
        img.addEventListener('mousedown', function(e) {
            if (currentZoom > 1) {
                isPanning = true;
                startX = e.clientX - translateX;
                startY = e.clientY - translateY;
                img.style.cursor = 'grabbing';
                e.preventDefault();
            }
        });
        
        document.addEventListener('mousemove', function(e) {
            if (isPanning && currentZoom > 1) {
                translateX = e.clientX - startX;
                translateY = e.clientY - startY;
                updateZoomTransform();
            }
        });
        
        document.addEventListener('mouseup', function() {
            if (isPanning) {
                isPanning = false;
                if (img) img.style.cursor = 'grab';
            }
        });
        
        // Touch events for mobile
        let lastTouchDist = 0;
        let touchStartX = 0;
        let touchStartY = 0;
        let touchTranslateX = 0;
        let touchTranslateY = 0;
        let isTouching = false;
        
        img.addEventListener('touchstart', function(e) {
            if (e.touches.length === 1 && currentZoom > 1) {
                isTouching = true;
                touchStartX = e.touches[0].clientX - translateX;
                touchStartY = e.touches[0].clientY - translateY;
            } else if (e.touches.length === 2) {
                // Pinch to zoom
                const touch1 = e.touches[0];
                const touch2 = e.touches[1];
                lastTouchDist = Math.hypot(touch1.clientX - touch2.clientX, touch1.clientY - touch2.clientY);
            }
        }, { passive: true });
        
        img.addEventListener('touchmove', function(e) {
            e.preventDefault();
            
            if (e.touches.length === 1 && isTouching && currentZoom > 1) {
                translateX = e.touches[0].clientX - touchStartX;
                translateY = e.touches[0].clientY - touchStartY;
                updateZoomTransform();
            } else if (e.touches.length === 2) {
                const touch1 = e.touches[0];
                const touch2 = e.touches[1];
                const dist = Math.hypot(touch1.clientX - touch2.clientX, touch1.clientY - touch2.clientY);
                
                if (lastTouchDist > 0) {
                    const scale = dist / lastTouchDist;
                    const newZoom = Math.min(Math.max(currentZoom * scale, MIN_ZOOM), MAX_ZOOM);
                    
                    if (newZoom !== currentZoom) {
                        currentZoom = newZoom;
                        updateZoomTransform();
                        updateZoomLevelDisplay();
                    }
                }
                lastTouchDist = dist;
            }
        }, { passive: false });
        
        img.addEventListener('touchend', function(e) {
            isTouching = false;
            lastTouchDist = 0;
        }, { passive: true });
    }
    
    // Keyboard shortcut
    document.addEventListener('keydown', function(e) {
        if (e.key === 'Escape') {
            closeZoom();
        }
    });
});

const pricePerDay = <?= $saree['price_per_day'] ?>;
const depositAmt = <?= $saree['deposit_amount'] ?>;

let selectedDays = 3;
let quantity = 1;

document.addEventListener('DOMContentLoaded', function() {
    document.querySelectorAll('.duration-btn').forEach(btn => {
        btn.addEventListener('click', function() {
            document.querySelectorAll('.duration-btn').forEach(b => b.classList.remove('active'));
            this.classList.add('active');
            selectedDays = parseInt(this.dataset.days);
            updatePrice();
        });
    });
});

function updateQuantity(change) {
    quantity = Math.max(1, quantity + change);
    document.getElementById('qtyValue').textContent = quantity;
    updatePrice();
}

function updatePrice() {
    const rentalTotal = pricePerDay * selectedDays * quantity;
    const grandTotal = rentalTotal + depositAmt;
    
    document.getElementById('displayDays').textContent = selectedDays;
    document.getElementById('displayQty').textContent = quantity;
    document.getElementById('rentalTotal').textContent = rentalTotal.toLocaleString('en-IN');
    document.getElementById('grandTotal').textContent = grandTotal.toLocaleString('en-IN');
}

function toggleWishlist(sareeId) {
    if (typeof ajaxFetch !== 'function') {
        window.location.href = '<?= url('login.php') ?>';
        return;
    }
    
    ajaxFetch('<?= url('ajax/toggle-wishlist.php') ?>', {
        method: 'POST',
        body: JSON.stringify({ saree_id: sareeId })
    })
    .then(r => r.json())
    .then(data => {
        if (data.success) {
            const btn = document.querySelector('.wishlist-btn');
            if (data.wishlisted) {
                btn.innerHTML = '❤️';
                btn.classList.add('wishlisted');
            } else {
                btn.innerHTML = '♡';
                btn.classList.remove('wishlisted');
            }
            if (typeof showToast === 'function') showToast(data.message);
        } else {
            if (typeof showToast === 'function') showToast(data.message || 'Something went wrong');
            if (data.message && data.message.toLowerCase().includes('login')) {
                setTimeout(() => { window.location.href = '<?= url('login.php') ?>'; }, 1200);
            }
        }
    })
    .catch(() => {
        if (typeof showToast === 'function') showToast('Please login to add to wishlist');
        setTimeout(() => { window.location.href = '<?= url('login.php') ?>'; }, 1200);
    });
}

function addToCart() {
    const btn = document.querySelector('.add-to-cart-btn');
    const origText = btn.textContent;
    btn.textContent = 'Adding...';
    btn.disabled = true;

    if (typeof ajaxFetch !== 'function') {
        window.location.href = '<?= url('login.php') ?>';
        return;
    }

    ajaxFetch('<?= url('ajax/add-to-cart.php') ?>', {
        method: 'POST',
        body: JSON.stringify({ 
            saree_id: <?= $saree['id'] ?>, 
            days: selectedDays,
            quantity: quantity 
        })
    })
    .then(r => r.json())
    .then(data => {
        btn.textContent = origText;
        btn.disabled = false;
        if (data.success) {
            if (typeof showToast === 'function') showToast('🛍️ Added to cart!');
            if (typeof updateCartCount === 'function') updateCartCount();
        } else {
            if (typeof showToast === 'function') showToast(data.message || 'Failed to add to cart');
            if (data.message && data.message.toLowerCase().includes('login')) {
                setTimeout(() => { window.location.href = '<?= url('login.php') ?>'; }, 1200);
            }
        }
    })
    .catch(() => {
        btn.textContent = origText;
        btn.disabled = false;
        if (typeof showToast === 'function') showToast('Something went wrong. Please try again.');
    });
}

/* ── SCROLL REVEAL — calm fade-up for "You May Also Like" ── */
(function () {
    const els = document.querySelectorAll('.fade-in');
    if (!els.length) return;
    const io = new IntersectionObserver((entries) => {
        entries.forEach(e => {
            if (e.isIntersecting) { e.target.classList.add('visible'); io.unobserve(e.target); }
        });
    }, { threshold: 0.12, rootMargin: '0px 0px -40px 0px' });
    els.forEach(el => io.observe(el));
})();

/* ── WRITE A REVIEW ── */
let selectedRating = 0;
let currentRentalId = 0;

window.openReviewModal = function(rentalId) {
    currentRentalId = rentalId;
    selectedRating = 0;
    document.getElementById('reviewText').value = '';
    document.querySelectorAll('#starPicker span').forEach(s => s.style.color = '#DDD');
    document.getElementById('reviewModal').classList.add('show');
};

window.closeReviewModal = function() {
    document.getElementById('reviewModal').classList.remove('show');
};

document.addEventListener('DOMContentLoaded', function() {
    document.querySelectorAll('#starPicker span').forEach(star => {
        star.addEventListener('click', function() {
            selectedRating = parseInt(this.dataset.val);
            document.querySelectorAll('#starPicker span').forEach((s, i) => {
                s.style.color = i < selectedRating ? '#C9A84C' : '#DDD';
            });
        });
    });

    const reviewModal = document.getElementById('reviewModal');
    if (reviewModal) {
        reviewModal.addEventListener('click', function(e) {
            if (e.target === this) closeReviewModal();
        });
    }
});

window.submitReview = function(sareeId) {
    if (!selectedRating) {
        if (typeof showToast === 'function') showToast('Please select a rating');
        return;
    }
    if (!currentRentalId) {
        if (typeof showToast === 'function') showToast('No eligible order found for this review');
        return;
    }

    const reviewText = document.getElementById('reviewText').value.trim();
    const submitBtn = document.querySelector('.btn-submit');
    const origText = submitBtn.textContent;
    submitBtn.textContent = 'Submitting...';
    submitBtn.disabled = true;

    ajaxFetch('<?= url('ajax/submit-review.php') ?>', {
        method: 'POST',
        body: JSON.stringify({
            saree_id: sareeId,
            rental_id: currentRentalId,
            rating: selectedRating,
            review_text: reviewText
        })
    })
    .then(r => r.json())
    .then(data => {
        submitBtn.textContent = origText;
        submitBtn.disabled = false;
        if (data.success) {
            if (typeof showToast === 'function') showToast(data.message || 'Review submitted!');
            closeReviewModal();
            setTimeout(() => window.location.reload(), 800);
        } else {
            if (typeof showToast === 'function') showToast(data.message || 'Failed to submit review');
        }
    })
    .catch(() => {
        submitBtn.textContent = origText;
        submitBtn.disabled = false;
        if (typeof showToast === 'function') showToast('Something went wrong. Please try again.');
    });
};

updatePrice();
</script>
</body>
</html>