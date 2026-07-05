<?php
require_once 'config/db.php';
require_once 'config/app.php';
require_once 'includes/auth.php';

// Browsing is open to guests — real e-commerce sites never force registration
// just to view the catalog. Login is required only at wishlist/cart/checkout.

function toFilterArray($val) {
    if ($val === null) return [];
    if (is_array($val)) return array_values(array_filter($val, fn($v) => $v !== ''));
    return $val === '' ? [] : [$val];
}

// Removes one value from one filter group and rebuilds the query string,
// used by the active-filter chip "x" links.
function removeFilterUrl($occasionSel, $fabricSel, $colorSel, $search, $sort, $key, $value) {
    $sets = ['occasion' => $occasionSel, 'fabric' => $fabricSel, 'color' => $colorSel];
    $sets[$key] = array_values(array_diff($sets[$key], [$value]));
    $qs = [];
    if ($sets['occasion']) $qs['occasion'] = $sets['occasion'];
    if ($sets['fabric'])   $qs['fabric']   = $sets['fabric'];
    if ($sets['color'])    $qs['color']    = $sets['color'];
    if ($search)            $qs['search']  = $search;
    if ($sort !== 'newest') $qs['sort']    = $sort;
    return url('browse.php') . ($qs ? '?' . http_build_query($qs) : '');
}

// occasion/fabric/color now support multiple selections (checkboxes).
// toFilterArray() also accepts a plain string so old single-value links
// from the navbar mega-menu (?occasion=Wedding) keep working unchanged.
$occasionSel = toFilterArray($_GET['occasion'] ?? null);
$fabricSel   = toFilterArray($_GET['fabric']   ?? null);
$colorSel    = toFilterArray($_GET['color']    ?? null);
$sort        = $_GET['sort']   ?? 'newest';
$search      = $_GET['search'] ?? '';

// ── SEO meta (varies by active filter so each filtered view is unique) ────
$seoBits = array_merge($occasionSel, $fabricSel, $colorSel);
if ($search) $seoBits[] = '"' . $search . '"';
$pageTitle = $seoBits
    ? implode(' ', $seoBits) . ' Sarees on Rent — VASTRA™'
    : 'Browse Sarees on Rent — VASTRA™';
$metaDesc = $seoBits
    ? 'Rent ' . implode(', ', $seoBits) . ' sarees on VASTRA. Premium silks, free pickup & 100% refundable deposit.'
    : 'Browse our full collection of premium sarees available for rent — Kanjivaram, Banarasi, and more, starting at ₹299/day.';
$metaDesc = mb_substr($metaDesc, 0, 160);
// Canonical points to the clean, unfiltered URL — filtered/sorted views are
// the same underlying page for search engines, this avoids duplicate-content issues.
$canonicalUrl = SITE_URL . '/browse.php';

$sortOptions = [
    'newest'         => 'Newest First',
    'price_low'      => 'Price: Low → High',
    'price_high'     => 'Price: High → Low',
    'popular'        => 'Most Popular',
    'ml_recommended' => 'Recommended for You',
];

$where  = ["available = 1"];
$params = [];

if ($search) {
    // Escape LIKE wildcard characters in the raw input so a literal % or _
    // (e.g. someone searching "50% off") doesn't get treated as a SQL wildcard.
    $searchEscaped = str_replace(['\\', '%', '_'], ['\\\\', '\\%', '\\_'], $search);
    $where[]  = "(name LIKE ? OR occasion LIKE ? OR fabric LIKE ?)";
    $params[] = "%$searchEscaped%";
    $params[] = "%$searchEscaped%";
    $params[] = "%$searchEscaped%";
}
if ($occasionSel) {
    $where[] = "occasion IN (" . implode(',', array_fill(0, count($occasionSel), '?')) . ")";
    $params  = array_merge($params, $occasionSel);
}
if ($fabricSel) {
    $where[] = "fabric IN (" . implode(',', array_fill(0, count($fabricSel), '?')) . ")";
    $params  = array_merge($params, $fabricSel);
}
if ($colorSel) {
    $where[] = "color IN (" . implode(',', array_fill(0, count($colorSel), '?')) . ")";
    $params  = array_merge($params, $colorSel);
}

$orderBy = match($sort) {
    'price_low'      => 'price_per_day ASC',
    'price_high'     => 'price_per_day DESC',
    'popular'        => 'id DESC',
    // ml_recommended re-orders results in PHP after the ML call below;
    // the SQL itself just needs a sane base order to fall back to if the
    // ML conditions aren't met (multi-occasion, search active, or the
    // service is down) — 'popular' is the most reasonable base case.
    'ml_recommended' => 'id DESC',
    default          => 'created_at DESC'
};

$page = max(1, (int)($_GET['page'] ?? 1));
$perPage = 12;
$offset = ($page - 1) * $perPage;

$countSql = "SELECT COUNT(*) FROM sarees WHERE " . implode(' AND ', $where);
$countStmt = $pdo->prepare($countSql);
$countStmt->execute($params);
$totalItems = $countStmt->fetchColumn();
$totalPages = max(1, (int)ceil($totalItems / $perPage));

$sql  = "SELECT * FROM sarees WHERE " . implode(' AND ', $where) . " ORDER BY $orderBy LIMIT $perPage OFFSET $offset";
$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$sarees = $stmt->fetchAll();

// ── ML re-ranking ("Recommended for You" sort) ──────────────────────────
// Scope, deliberately narrow: only re-ranks via the ML service when
// exactly one occasion is selected and no search term is active. The
// /recommend endpoint was designed around a single occasion context, not
// arbitrary multi-filter combinations — extending it to handle every
// filter combination would be a bigger redesign, not a safe assumption to
// make silently. Outside this scope, the page already has a sane base
// order (popular) from the SQL above, so nothing breaks; it just isn't
// ML-ranked for that particular filter combination.
$mlReasonsBySareeId = [];
$mlActiveForThisPage = false;

if ($sort === 'ml_recommended' && count($occasionSel) === 1 && $search === '' && !empty($sarees)) {
    require_once 'includes/ml_recommender.php';
    $pageIds = array_column($sarees, 'id');
    // The ML service caps top_n at 10 (see schemas.py); browse.php's page
    // size is 12, so requesting more than 10 would fail Pydantic validation.
    // Sarees beyond the first 10 simply keep their original SQL order,
    // appended after the ranked ones in the usort below — never dropped.
    $mlTopN = min(count($pageIds), 10);
    $mlResult = getMLRecommendations(['occasion' => $occasionSel[0]], null, $mlTopN);

    if (!empty($mlResult['items'])) {
        $rankById = [];
        foreach ($mlResult['items'] as $rank => $item) {
            $rankById[$item['saree_id']] = $rank;
            $mlReasonsBySareeId[$item['saree_id']] = $item;
        }
        // Re-order only the current page's results according to ML rank;
        // sarees the ML call didn't return (e.g. it returned fewer than
        // a full page) keep their original relative order, appended after
        // the ranked ones — never dropped from the page.
        usort($sarees, function ($a, $b) use ($rankById) {
            $rankA = $rankById[$a['id']] ?? PHP_INT_MAX;
            $rankB = $rankById[$b['id']] ?? PHP_INT_MAX;
            return $rankA <=> $rankB;
        });
        $mlActiveForThisPage = true;
    }
    // If $mlResult['items'] is empty (service down, or genuinely no
    // matches), $sarees keeps its original SQL order — same honest
    // fallback discipline as product.php's related-products section.
}

$wishlisted = [];
if (isLoggedIn()) {
    try {
        $wStmt = $pdo->prepare("SELECT saree_id FROM wishlist WHERE user_id = ?");
        $wStmt->execute([$_SESSION['user_id']]);
        $wishlisted = array_column($wStmt->fetchAll(), 'saree_id');
    } catch(Exception $e) {}
}

$occasions = ['Wedding','Festival','Party','Casual','Reception','Sangeet','Pooja'];
$fabrics   = ['Silk','Cotton','Georgette','Chanderi','Chiffon','Banarasi','Kanjivaram'];
$colors    = ['Red','Maroon','Blue','Green','Pink','Yellow','Purple','Gold'];

$svgPalette = [
    ['#8B2F3F','#C9A84C','#6B1F2A'],
    ['#2C3E7A','#E2C97E','#1a2550'],
    ['#276749','#C9A84C','#1a4230'],
    ['#744210','#C9A84C','#4a2800'],
    ['#553C9A','#E2C97E','#3a2870'],
    ['#6B2737','#C9A84C','#4a1525'],
];

// Get badge color
function getBadgeStyle($badge) {
    $badge = strtolower($badge);
    switch($badge) {
        case 'premium':
            return ['bg' => '#1A1A1A', 'color' => '#C9A84C'];
        case 'popular':
            return ['bg' => '#6B1F2A', 'color' => '#FFFFFF'];
        case 'new':
            return ['bg' => '#C9A84C', 'color' => '#1A1A1A'];
        default:
            return ['bg' => '#666666', 'color' => '#FFFFFF'];
    }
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

    <!-- Open Graph (Facebook, WhatsApp link previews) -->
    <meta property="og:type" content="website">
    <meta property="og:title" content="<?= htmlspecialchars($pageTitle) ?>">
    <meta property="og:description" content="<?= htmlspecialchars($metaDesc) ?>">
    <meta property="og:url" content="<?= htmlspecialchars($canonicalUrl) ?>">
    <meta property="og:site_name" content="VASTRA">

    <link rel="icon" type="image/svg+xml" href="<?= asset("favicon.svg") ?>">
    
    <link href="https://fonts.googleapis.com/css2?family=Playfair+Display:ital,wght@0,400;0,500;0,600;0,700;1,400&family=DM+Sans:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="<?= url("css/style.css") ?>">
    
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }
        
        .browse-page {
            background: #FAFAFA;
            min-height: 100vh;
        }
        
        .filter-bar-pro {
            background: rgba(255,255,255,0.92);
            backdrop-filter: blur(12px);
            -webkit-backdrop-filter: blur(12px);
            border-bottom: 1px solid rgba(232,226,218,0.5);
            padding: 14px 5%;
            display: flex;
            align-items: center;
            gap: 12px;
            flex-wrap: wrap;
            position: sticky;
            top: 100px;
            z-index: 50;
            box-shadow: 0 2px 20px rgba(0,0,0,0.04);
            min-height: 60px;
        }
        
        .filter-pill-group {
            position: relative;
        }
        .filter-pill {
            display: flex;
            align-items: center;
            gap: 6px;
            padding: 9px 16px;
            border: 1.5px solid #EAEAEA;
            border-radius: 40px;
            background: #FFFFFF;
            font-family: 'DM Sans', sans-serif;
            font-size: 12px;
            font-weight: 500;
            color: #333;
            cursor: pointer;
            transition: all 0.3s ease;
            white-space: nowrap;
        }
        .filter-pill:hover {
            border-color: #C9A84C;
            transform: translateY(-1px);
            box-shadow: 0 4px 12px rgba(201,168,76,0.1);
        }
        .filter-pill.active {
            border-color: #6B1F2A;
            background: #FBF3F0;
            color: #6B1F2A;
        }
        .filter-pill-group.open .filter-pill {
            border-color: #C9A84C;
            box-shadow: 0 4px 12px rgba(201,168,76,0.1);
        }
        .filter-pill svg {
            transition: transform 0.2s ease;
            flex-shrink: 0;
        }
        .filter-pill-group.open .filter-pill svg {
            transform: rotate(180deg);
        }

        .filter-panel {
            position: absolute;
            top: calc(100% + 8px);
            left: 0;
            background: #FFFFFF;
            border: 1px solid #EAEAEA;
            border-radius: 12px;
            box-shadow: 0 16px 48px rgba(0,0,0,0.1);
            padding: 14px;
            min-width: 200px;
            max-width: calc(100vw - 32px);
            display: none;
            flex-direction: column;
            gap: 2px;
            z-index: 200;
        }
        .filter-pill-group.open .filter-panel {
            display: flex;
            animation: fadeIn 0.2s ease forwards;
        }

        .filter-check {
            display: flex;
            align-items: center;
            gap: 10px;
            padding: 7px 6px;
            font-size: 13px;
            color: #444;
            cursor: pointer;
            border-radius: 6px;
            transition: background 0.2s ease;
        }
        .filter-check:hover {
            background: #FAFAFA;
        }
        .filter-check input {
            accent-color: #6B1F2A;
            width: 14px;
            height: 14px;
            cursor: pointer;
        }
        .color-dot {
            width: 12px;
            height: 12px;
            border-radius: 50%;
            border: 1px solid rgba(0,0,0,0.15);
            flex-shrink: 0;
        }

        .filter-panel-actions {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-top: 8px;
            padding-top: 10px;
            border-top: 1px solid #F0F0F0;
        }
        .filter-panel-clear {
            background: none;
            border: none;
            color: #888;
            font-size: 12px;
            cursor: pointer;
            padding: 4px;
        }
        .filter-panel-clear:hover {
            color: #C53030;
        }
        .filter-panel-apply {
            background: #6B1F2A;
            color: #fff;
            border: none;
            border-radius: 30px;
            padding: 7px 18px;
            font-size: 12px;
            font-weight: 500;
            cursor: pointer;
            transition: all 0.2s;
        }
        .filter-panel-apply:hover {
            background: #561824;
            transform: translateY(-1px);
        }
        .filter-panel-sort {
            min-width: 180px;
        }

        .active-tags-row {
            display: flex;
            flex-wrap: wrap;
            gap: 8px;
            padding: 12px 5% 0;
        }
        .active-tag {
            display: inline-flex;
            align-items: center;
            gap: 6px;
            padding: 6px 14px;
            background: #FBF3F0;
            border: 1px solid #E8D5CC;
            border-radius: 30px;
            font-size: 12px;
            color: #6B1F2A;
            text-decoration: none;
            transition: all 0.2s ease;
            font-weight: 500;
        }
        .active-tag:hover {
            background: #F5E2DC;
            border-color: #6B1F2A;
            transform: translateY(-1px);
        }
        
        .filter-clear-btn {
            padding: 9px 18px;
            border: 1.5px solid #EAEAEA;
            border-radius: 40px;
            color: #666;
            font-size: 11px;
            font-weight: 500;
            cursor: pointer;
            transition: all 0.3s ease;
            background: transparent;
            white-space: nowrap;
            text-decoration: none;
        }
        .filter-clear-btn:hover {
            border-color: #C53030;
            color: #C53030;
            background: transparent;
        }
        
        .results-count {
            margin-left: auto;
            font-size: 12px;
            color: #888;
            white-space: nowrap;
            font-weight: 400;
        }
        
        .browse-container {
            max-width: 1400px;
            margin: 0 auto;
            padding: 32px 5% 60px;
            overflow-x: hidden;
        }
        
        .saree-grid-pro {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(min(280px, 100%), 1fr));
            gap: 28px;
        }
        
        .saree-card-pro {
            background: #FFFFFF;
            overflow: hidden;
            transition: all 0.35s ease;
            position: relative;
            border-radius: 4px;
        }
        .saree-card-pro:hover {
            transform: translateY(-4px);
            box-shadow: 0 12px 40px rgba(0,0,0,0.06);
        }
        
        .saree-card-img {
            aspect-ratio: 3/4;
            position: relative;
            overflow: hidden;
            background: #F5F0EA;
        }
        .saree-card-img img {
            position: absolute;
            inset: 0;
            width: 100%;
            height: 100%;
            object-fit: cover;
            object-position: top center;
            transition: transform 0.7s ease;
            display: block;
        }
        .saree-card-pro:hover .saree-card-img img {
            transform: scale(1.05);
        }
        
        .saree-badge {
            position: absolute;
            top: 12px;
            left: 12px;
            padding: 4px 12px;
            font-size: 9px;
            font-weight: 700;
            letter-spacing: 0.8px;
            text-transform: uppercase;
            border-radius: 3px;
            z-index: 3;
            box-shadow: 0 2px 8px rgba(0,0,0,0.08);
        }

        .wish-corner-btn {
            position: absolute;
            top: 12px;
            right: 12px;
            width: 30px;
            height: 30px;
            border-radius: 50%;
            background: rgba(255,255,255,0.0);
            border: none;
            cursor: pointer;
            display: flex;
            align-items: center;
            justify-content: center;
            z-index: 4;
            transition: background 0.25s ease, transform 0.2s ease;
            padding: 0;
        }
        .wish-corner-btn svg {
            width: 17px;
            height: 17px;
            stroke: #fff;
            stroke-width: 1.4;
            fill: none;
            transition: fill 0.25s ease, stroke 0.25s ease, transform 0.2s ease;
            filter: drop-shadow(0 1px 2px rgba(0,0,0,0.35));
        }
        .wish-corner-btn:hover {
            background: rgba(255,255,255,0.14);
            transform: scale(1.06);
        }
        .wish-corner-btn:hover svg {
            stroke: #fff;
        }
        .wish-corner-btn:active svg {
            transform: scale(0.88);
        }
        .wish-corner-btn.wishlisted svg {
            fill: #C53030;
            stroke: #C53030;
            filter: drop-shadow(0 1px 3px rgba(197,48,48,0.35));
        }

        .card-overlay {
            position: absolute;
            inset: 0;
            background: rgba(43,18,22,0.0);
            display: flex;
            align-items: center;
            justify-content: center;
            opacity: 0;
            transition: all 0.4s ease;
            z-index: 2;
        }
        .saree-card-pro:hover .card-overlay {
            opacity: 1;
            background: rgba(43,18,22,0.42);
        }
        .quick-view-btn {
            padding: 12px 28px;
            background: #FFFFFF;
            color: #6B1F2A;
            border: none;
            border-radius: 30px;
            font-size: 11px;
            font-weight: 600;
            letter-spacing: 1.5px;
            text-transform: uppercase;
            cursor: pointer;
            text-decoration: none;
            transform: translateY(8px);
            transition: transform 0.3s ease, background 0.2s ease;
        }
        .saree-card-pro:hover .quick-view-btn { transform: translateY(0); }
        .quick-view-btn:hover { background: #F5F0EA; }
        
        .saree-card-body {
            padding: 16px 4px 4px;
        }
        .saree-card-name {
            font-family: 'Playfair Display', serif;
            font-size: 16px;
            font-weight: 600;
            color: #1A1A1A;
            margin-bottom: 3px;
        }
        .saree-card-sub {
            font-size: 11px;
            color: #8A7A6A;
            margin-bottom: 10px;
            letter-spacing: 0.3px;
        }
        .saree-card-price {
            display: flex;
            align-items: baseline;
            gap: 8px;
            margin-bottom: 14px;
            flex-wrap: wrap;
        }
        .price-big {
            font-size: 18px;
            font-weight: 700;
            color: #6B1F2A;
        }
        .price-sm {
            font-size: 11px;
            color: #8A7A6A;
        }
        .deposit-badge {
            font-size: 10px;
            color: #8A7A6A;
            background: #F5F0EA;
            padding: 2px 10px;
            border-radius: 20px;
            margin-left: auto;
            font-weight: 600;
        }
        .saree-card-why {
            font-size: 10.5px;
            color: #8A7A6A;
            font-style: italic;
            margin-bottom: 8px;
            line-height: 1.3;
            overflow: hidden;
            text-overflow: ellipsis;
            white-space: nowrap;
        }
        
        .btn-book {
            display: block;
            width: 100%;
            text-align: center;
            padding: 10px;
            background: #6B1F2A;
            border-radius: 30px;
            color: #FFFFFF;
            font-weight: 500;
            font-size: 11px;
            letter-spacing: 0.5px;
            transition: all 0.25s ease;
            border: none;
            cursor: pointer;
            text-decoration: none;
        }
        .btn-book:hover {
            background: #4A1520;
            transform: translateY(-1px);
        }
        
        .empty-browse {
            text-align: center;
            padding: 80px 20px;
            color: #888;
        }
        .empty-browse .empty-icon {
            font-size: 48px;
            margin-bottom: 16px;
            opacity: 0.5;
        }
        .empty-browse p:first-of-type {
            font-size: 16px;
            font-weight: 500;
            margin-bottom: 8px;
            color: #333;
        }
        .btn-view-all {
            display: inline-block;
            padding: 12px 32px;
            background: #3E1F1F;
            color: #C9A84C;
            border-radius: 4px;
            text-decoration: none;
            font-weight: 600;
            font-size: 14px;
            transition: all 0.2s;
            border: none;
            cursor: pointer;
            margin-top: 16px;
        }
        .btn-view-all:hover {
            background: #2A1212;
            transform: translateY(-2px);
        }
        
        .pagination {
            display: flex;
            justify-content: center;
            gap: 6px;
            margin: 40px 0 20px;
            flex-wrap: wrap;
        }
        .pagination a {
            padding: 8px 16px;
            border: 1.5px solid #EAEAEA;
            border-radius: 30px;
            font-size: 12px;
            text-decoration: none;
            color: #333;
            transition: all 0.2s;
            font-weight: 500;
        }
        .pagination a:hover {
            border-color: #C9A84C;
            transform: translateY(-2px);
        }
        .pagination a.active {
            background: #6B1F2A;
            color: #fff;
            border-color: #6B1F2A;
        }
        
        @keyframes fadeIn {
            from {
                opacity: 0;
                transform: translateY(10px);
            }
            to {
                opacity: 1;
                transform: translateY(0);
            }
        }
        
        .fade-in {
            animation: fadeIn 0.5s ease forwards;
        }
        
        .fade-in-delay-1 { animation-delay: 0.05s; opacity: 0; }
        .fade-in-delay-2 { animation-delay: 0.1s; opacity: 0; }
        .fade-in-delay-3 { animation-delay: 0.15s; opacity: 0; }
        .fade-in-delay-4 { animation-delay: 0.2s; opacity: 0; }
        
        @media (max-width: 992px) {
            .filter-bar-pro {
                padding: 10px 4%;
                gap: 8px;
            }
        }
        
        @media (max-width: 768px) {
            .filter-bar-pro {
                padding: 10px 4%;
                gap: 6px;
                flex-wrap: wrap;
                position: sticky;
                top: 94px;
            }
            .filter-pill {
                padding: 6px 12px;
                font-size: 11px;
            }
            .results-count {
                margin-left: 0;
                width: 100%;
                text-align: center;
                order: 1;
            }
            .saree-grid-pro {
                grid-template-columns: 1fr;
                gap: 16px;
            }
            .saree-card-name {
                font-size: 15px;
            }
            .price-big {
                font-size: 17px;
            }
            .browse-container {
                padding: 20px 4% 80px;
            }
            .filter-clear-btn {
                padding: 6px 12px;
                font-size: 10px;
            }
            .active-tags-row {
                padding: 8px 4% 0;
            }
        }
        
        @media (max-width: 600px) {
            .filter-bar-pro {
                padding: 8px 3%;
                gap: 5px;
            }
            .filter-pill {
                font-size: 10px;
                padding: 5px 10px;
            }
            .saree-grid-pro {
                grid-template-columns: 1fr;
                gap: 16px;
            }
            .browse-container {
                padding: 16px 3% 32px;
            }
            .filter-clear-btn {
                font-size: 9px;
                padding: 5px 10px;
            }
            .results-count {
                font-size: 11px;
            }
            .pagination a {
                padding: 5px 10px;
                font-size: 11px;
            }
        }
        
        @media (max-width: 360px) {
            .filter-pill {
                font-size: 9px;
                padding: 4px 8px;
            }
            .filter-bar-pro {
                gap: 4px;
                padding: 6px 2%;
            }
        }
    </style>
</head>
<body class="browse-page">

<?php include 'includes/navbar.php'; ?>

<!-- Filter Bar - Glassmorphism -->
<div class="filter-bar-pro">
    <form method="GET" style="display:contents;" id="filterForm">
        <input type="hidden" name="search" value="<?= htmlspecialchars($search) ?>">

        <div class="filter-pill-group" data-filter="occasion">
            <button type="button" class="filter-pill <?= $occasionSel ? 'active' : '' ?>" onclick="toggleFilterPanel(this)">
                Occasion<?= $occasionSel ? ' (' . count($occasionSel) . ')' : '' ?>
                <svg width="10" height="10" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M6 9l6 6 6-6"/></svg>
            </button>
            <div class="filter-panel">
                <?php foreach ($occasions as $occ): ?>
                    <label class="filter-check">
                        <input type="checkbox" name="occasion[]" value="<?= $occ ?>" <?= in_array($occ, $occasionSel) ? 'checked' : '' ?>>
                        <span><?= $occ ?></span>
                    </label>
                <?php endforeach; ?>
                <div class="filter-panel-actions">
                    <button type="button" class="filter-panel-clear" onclick="clearGroup(this)">Clear</button>
                    <button type="submit" class="filter-panel-apply">Apply</button>
                </div>
            </div>
        </div>

        <div class="filter-pill-group" data-filter="fabric">
            <button type="button" class="filter-pill <?= $fabricSel ? 'active' : '' ?>" onclick="toggleFilterPanel(this)">
                Fabric<?= $fabricSel ? ' (' . count($fabricSel) . ')' : '' ?>
                <svg width="10" height="10" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M6 9l6 6 6-6"/></svg>
            </button>
            <div class="filter-panel">
                <?php foreach ($fabrics as $fab): ?>
                    <label class="filter-check">
                        <input type="checkbox" name="fabric[]" value="<?= $fab ?>" <?= in_array($fab, $fabricSel) ? 'checked' : '' ?>>
                        <span><?= $fab ?></span>
                    </label>
                <?php endforeach; ?>
                <div class="filter-panel-actions">
                    <button type="button" class="filter-panel-clear" onclick="clearGroup(this)">Clear</button>
                    <button type="submit" class="filter-panel-apply">Apply</button>
                </div>
            </div>
        </div>

        <div class="filter-pill-group" data-filter="color">
            <button type="button" class="filter-pill <?= $colorSel ? 'active' : '' ?>" onclick="toggleFilterPanel(this)">
                Color<?= $colorSel ? ' (' . count($colorSel) . ')' : '' ?>
                <svg width="10" height="10" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M6 9l6 6 6-6"/></svg>
            </button>
            <div class="filter-panel">
                <?php foreach ($colors as $col): ?>
                    <label class="filter-check">
                        <input type="checkbox" name="color[]" value="<?= $col ?>" <?= in_array($col, $colorSel) ? 'checked' : '' ?>>
                        <span class="color-dot" style="background:<?= strtolower(htmlspecialchars($col)) ?>"></span>
                        <span><?= $col ?></span>
                    </label>
                <?php endforeach; ?>
                <div class="filter-panel-actions">
                    <button type="button" class="filter-panel-clear" onclick="clearGroup(this)">Clear</button>
                    <button type="submit" class="filter-panel-apply">Apply</button>
                </div>
            </div>
        </div>

        <div class="filter-pill-group" data-filter="sort">
            <button type="button" class="filter-pill" onclick="toggleFilterPanel(this)">
                Sort: <?= $sortOptions[$sort] ?? 'Newest First' ?>
                <svg width="10" height="10" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M6 9l6 6 6-6"/></svg>
            </button>
            <div class="filter-panel filter-panel-sort">
                <?php foreach ($sortOptions as $val => $label): ?>
                    <label class="filter-check">
                        <input type="radio" name="sort" value="<?= $val ?>" <?= $sort === $val ? 'checked' : '' ?> onchange="this.form.submit()">
                        <span><?= $label ?></span>
                    </label>
                <?php endforeach; ?>
            </div>
        </div>

        <?php if ($occasionSel || $fabricSel || $colorSel || $search): ?>
            <a href="<?= url("browse.php") ?>" class="filter-clear-btn">Clear All</a>
        <?php endif; ?>
        
        <div class="results-count">
            <?= $totalItems ?> item<?= $totalItems != 1 ? 's' : '' ?>
        </div>
    </form>
</div>

<?php
$activeTags = [];
foreach ($occasionSel as $v) $activeTags[] = ['label' => $v, 'url' => removeFilterUrl($occasionSel, $fabricSel, $colorSel, $search, $sort, 'occasion', $v)];
foreach ($fabricSel as $v)   $activeTags[] = ['label' => $v, 'url' => removeFilterUrl($occasionSel, $fabricSel, $colorSel, $search, $sort, 'fabric', $v)];
foreach ($colorSel as $v)    $activeTags[] = ['label' => $v, 'url' => removeFilterUrl($occasionSel, $fabricSel, $colorSel, $search, $sort, 'color', $v)];
if ($search) {
    $qsNoSearch = [];
    if ($occasionSel)        $qsNoSearch['occasion'] = $occasionSel;
    if ($fabricSel)          $qsNoSearch['fabric']   = $fabricSel;
    if ($colorSel)            $qsNoSearch['color']    = $colorSel;
    if ($sort !== 'newest')  $qsNoSearch['sort']     = $sort;
    $activeTags[] = [
        'label' => '"' . $search . '"',
        'url'   => url('browse.php') . ($qsNoSearch ? '?' . http_build_query($qsNoSearch) : ''),
    ];
}
?>
<?php if ($activeTags): ?>
<div class="active-tags-row">
    <?php foreach ($activeTags as $tag): ?>
        <a href="<?= htmlspecialchars($tag['url']) ?>" class="active-tag">
            <?= htmlspecialchars($tag['label']) ?>
            <svg width="10" height="10" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><path d="M18 6L6 18M6 6l12 12"/></svg>
        </a>
    <?php endforeach; ?>
</div>
<?php endif; ?>

<!-- Browse Grid -->
<div class="browse-container">

    <?php if (empty($sarees)): ?>
        <div class="empty-browse">
            <div class="empty-icon">✨</div>
            <p>No sarees found</p>
            <p style="font-size: 12px; margin-top: 4px; color: #8A7A6A;">Try adjusting your filters</p>
            <a href="<?= url("browse.php") ?>" class="btn-view-all">View All Sarees</a>
        </div>
    <?php else: ?>
        <div class="saree-grid-pro">
            <?php
           $occasionPhotoMap = [
                'Wedding'   => 'photo-1610189844775-fab9c70b3406',
                'Festival'  => 'photo-1583391733956-6c78276477e2',
                'Party'     => 'photo-1583391733981-8498408b5e3b',
                'Reception' => 'photo-1610189025418-6c78276477e2',
                'Sangeet'   => 'photo-1606760227091-3dd870d97f81',
                'Casual'    => 'photo-1610189349520-689b8a6cb6cb',
            ];
            $defaultPhotoId = 'photo-1610189349520-689b8a6cb6cb';
            foreach ($sarees as $i => $saree):
                $img = $saree['image'];
                $hasRealImage = !empty($img);
                $src = $hasRealImage
                    ? (str_starts_with($img, 'http') ? $img : url('uploads/sarees/') . $img)
                    : 'https://images.unsplash.com/' . ($occasionPhotoMap[$saree['occasion']] ?? $defaultPhotoId) . '?w=600&q=80';
                $sc = $svgPalette[$saree['id'] % count($svgPalette)];
                $isWished = in_array($saree['id'], $wishlisted);
                $delayClass = 'fade-in-delay-' . (($i % 4) + 1);
                $svgFallback = "this.onerror=null;this.style.display='none';this.insertAdjacentHTML('afterend','<svg viewBox=\\'0 0 280 300\\' xmlns=\\'http://www.w3.org/2000/svg\\' style=\\'width:100%;height:100%;display:block;position:absolute;inset:0\\'><rect width=\\'280\\' height=\\'300\\' fill=\\'{$sc[0]}\\'/><polygon points=\\'140,65 210,130 140,200 70,130\\' fill=\\'{$sc[2]}\\'/><polygon points=\\'140,85 195,130 140,180 85,130\\' fill=\\'{$sc[1]}\\' opacity=\\'0.5\\'/><circle cx=\\'140\\' cy=\\'130\\' r=\\'8\\' fill=\\'{$sc[1]}\\'/><rect x=\\'18\\' y=\\'258\\' width=\\'244\\' height=\\'32\\' fill=\\'{$sc[2]}\\' opacity=\\'0.85\\'/></svg>')";
                
                $badgeStyle = getBadgeStyle($saree['badge'] ?? '');
            ?>
            <div class="saree-card-pro <?= $delayClass ?> fade-in">
                <div class="saree-card-img">
                    <img src="<?= htmlspecialchars($src) ?>"
                          alt="<?= htmlspecialchars($saree['name']) ?>"
                          loading="lazy"
                         onerror="<?= htmlspecialchars($svgFallback) ?>">
                    
                    <?php if (!empty($saree['badge'])): ?>
                        <span class="saree-badge" style="background:<?= $badgeStyle['bg'] ?>; color:<?= $badgeStyle['color'] ?>;">
                            <?= htmlspecialchars($saree['badge']) ?>
                        </span>
                    <?php endif; ?>

                    <button class="wish-corner-btn <?= $isWished ? 'wishlisted' : '' ?>"
                            onclick="toggleWishlistCard(<?= $saree['id'] ?>, this)"
                            title="<?= $isWished ? 'Remove from wishlist' : 'Add to wishlist' ?>"
                            aria-label="Wishlist">
                        <svg viewBox="0 0 24 24" xmlns="http://www.w3.org/2000/svg">
                            <path d="M12 20.5s-7.5-4.6-10.2-9.4C.3 8.1 1.6 4.8 4.6 3.8c2-.7 4 0 5.4 1.9.3.4 1.6.4 1.9 0C13.4 3.8 15.4 3.1 17.4 3.8c3 1 4.3 4.3 2.8 7.3C17.5 15.9 12 20.5 12 20.5z"/>
                        </svg>
                    </button>

                    <div class="card-overlay">
                        <a href="<?= url('product.php?id=' . ($saree['id'])) ?>" class="quick-view-btn">Quick View</a>
                    </div>
                </div>
                
                <div class="saree-card-body">
                    <div class="saree-card-name"><?= htmlspecialchars($saree['name']) ?></div>
                    <div class="saree-card-sub">
                        <?= htmlspecialchars($saree['occasion']) ?> • 
                        <?= htmlspecialchars($saree['fabric']) ?>
                    </div>
                    <?php if ($mlActiveForThisPage && isset($mlReasonsBySareeId[$saree['id']])): ?>
                        <div class="saree-card-why" title="<?= htmlspecialchars(implode('; ', $mlReasonsBySareeId[$saree['id']]['reasons'])) ?>">
                            <?= htmlspecialchars($mlReasonsBySareeId[$saree['id']]['reasons'][0] ?? '') ?>
                        </div>
                    <?php endif; ?>
                    <div class="saree-card-price">
                        <span class="price-big">₹<?= number_format($saree['price_per_day']) ?></span>
                        <span class="price-sm">/ day</span>
                        <span class="deposit-badge">+₹<?= number_format($saree['deposit_amount']) ?></span>
                    </div>
                    <a href="<?= url('product.php?id=' . ($saree['id'])) ?>" class="btn-book">Rent Now →</a>
                </div>
            </div>
            <?php endforeach; ?>
        </div>
        
        <!-- Pagination -->
        <?php if ($totalPages > 1): ?>
        <div class="pagination">
            <?php for ($p = 1; $p <= $totalPages; $p++):
                $qs = $_GET;
                $qs['page'] = $p;
            ?>
                <a href="?<?= htmlspecialchars(http_build_query($qs)) ?>"
                    class="<?= $p == $page ? 'active' : '' ?>">
                    <?= $p ?>
                </a>
            <?php endfor; ?>
        </div>
        <?php endif; ?>
        
    <?php endif; ?>
</div>

<?php include 'includes/footer.php'; ?>
<div id="toast"></div>
<script>const SITE_URL = '<?= SITE_URL ?>';</script>
<script src="<?= url('js/main.js') ?>"></script>
<script>
function toggleFilterPanel(btn) {
    const group = btn.closest('.filter-pill-group');
    const panel = group.querySelector('.filter-panel');
    const isOpen = group.classList.contains('open');

    document.querySelectorAll('.filter-pill-group.open').forEach(g => {
        g.classList.remove('open');
        const p = g.querySelector('.filter-panel');
        if (p) { p.style.left = ''; p.style.right = ''; }
    });

    if (!isOpen) {
        group.classList.add('open');
        requestAnimationFrame(() => {
            const rect = panel.getBoundingClientRect();
            if (rect.right > window.innerWidth - 8) {
                panel.style.left = 'auto';
                panel.style.right = '0';
            }
        });
    }
}

function clearGroup(btn) {
    const panel = btn.closest('.filter-panel');
    panel.querySelectorAll('input[type=checkbox]').forEach(cb => cb.checked = false);
}

document.addEventListener('click', function(e) {
    if (!e.target.closest('.filter-pill-group')) {
        document.querySelectorAll('.filter-pill-group.open').forEach(g => g.classList.remove('open'));
    }
});

document.addEventListener('keydown', function(e) {
    if (e.key === 'Escape') {
        document.querySelectorAll('.filter-pill-group.open').forEach(g => g.classList.remove('open'));
    }
});

function toggleWishlistCard(sareeId, btn) {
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
            if (data.wishlisted) {
                btn.classList.add('wishlisted');
                btn.title = 'Remove from wishlist';
            } else {
                btn.classList.remove('wishlisted');
                btn.title = 'Add to wishlist';
            }
            if (typeof showToast === 'function') showToast(data.message);
        } else {
            if (typeof showToast === 'function') showToast(data.message);
            if (data.message && data.message.toLowerCase().includes('login')) {
                setTimeout(() => { window.location.href = '<?= url('login.php') ?>'; }, 1200);
            }
        }
    })
    .catch(err => {
        if (typeof showToast === 'function') showToast('Please login to add to wishlist');
        setTimeout(() => { window.location.href = '<?= url('login.php') ?>'; }, 1200);
    });
}
</script>
</body>
</html>