<?php
require_once 'config/db.php';
require_once 'includes/auth.php';
requireLogin();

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
    return '/vastra/browse.php' . ($qs ? '?' . http_build_query($qs) : '');
}

// occasion/fabric/color now support multiple selections (checkboxes).
// toFilterArray() also accepts a plain string so old single-value links
// from the navbar mega-menu (?occasion=Wedding) keep working unchanged.
$occasionSel = toFilterArray($_GET['occasion'] ?? null);
$fabricSel   = toFilterArray($_GET['fabric']   ?? null);
$colorSel    = toFilterArray($_GET['color']    ?? null);
$sort        = $_GET['sort']   ?? 'newest';
$search      = $_GET['search'] ?? '';

$sortOptions = [
    'newest'     => 'Newest First',
    'price_low'  => 'Price: Low → High',
    'price_high' => 'Price: High → Low',
    'popular'    => 'Most Popular',
];

$where  = ["available = 1"];
$params = [];

if ($search) {
    $where[]  = "(name LIKE ? OR occasion LIKE ? OR fabric LIKE ?)";
    $params[] = "%$search%";
    $params[] = "%$search%";
    $params[] = "%$search%";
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
    'price_low'  => 'price_per_day ASC',
    'price_high' => 'price_per_day DESC',
    'popular'    => 'id DESC',
    default      => 'created_at DESC'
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

$wishlisted = [];
try {
    $wStmt = $pdo->prepare("SELECT saree_id FROM wishlist WHERE user_id = ?");
    $wStmt->execute([$_SESSION['user_id']]);
    $wishlisted = array_column($wStmt->fetchAll(), 'saree_id');
} catch(Exception $e) {}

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
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Browse Sarees — VASTRA™</title>
    <link rel="icon" type="image/svg+xml" href="/vastra/assets/favicon.svg">
    
    <link href="https://fonts.googleapis.com/css2?family=Playfair+Display:ital,wght@0,400;0,500;0,600;0,700;1,400&family=DM+Sans:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="/vastra/css/style.css">
    
    <style>
        /* ======================================== */
        /* PROFESSIONAL BROWSE PAGE */
        /* ======================================== */
        
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }
        
        .browse-page {
            background: #FAFAFA;
            min-height: 100vh;
        }
        
        /* ======================================== */
        /* FILTER BAR - MINIMAL LUXURY */
        /* ======================================== */
        .filter-bar-pro {
            background: #FFFFFF;
            border-bottom: 1px solid #EAEAEA;
            padding: 16px 5%;
            display: flex;
            align-items: center;
            gap: 16px;
            flex-wrap: wrap;
            position: sticky;
            top: 0;
            z-index: 50;
            box-shadow: 0 2px 12px rgba(0,0,0,0.04);
        }
        
        .filter-pill-group {
            position: relative;
        }
        .filter-pill {
            display: flex;
            align-items: center;
            gap: 6px;
            padding: 10px 16px;
            border: 1px solid #EAEAEA;
            border-radius: 40px;
            background: #FFFFFF;
            font-family: 'DM Sans', sans-serif;
            font-size: 12px;
            color: #333;
            cursor: pointer;
            transition: all 0.3s ease;
            white-space: nowrap;
        }
        .filter-pill:hover {
            border-color: #C9A84C;
        }
        .filter-pill.active {
            border-color: #6B1F2A;
            background: #FBF3F0;
            color: #6B1F2A;
        }
        .filter-pill-group.open .filter-pill {
            border-color: #C9A84C;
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
            box-shadow: 0 12px 32px rgba(0,0,0,0.12);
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
        }
        .filter-panel-apply:hover {
            background: #561824;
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
            padding: 6px 12px;
            background: #FBF3F0;
            border: 1px solid #E8D5CC;
            border-radius: 30px;
            font-size: 12px;
            color: #6B1F2A;
            text-decoration: none;
            transition: all 0.2s ease;
        }
        .active-tag:hover {
            background: #F5E2DC;
            border-color: #6B1F2A;
        }
        
        .filter-clear-btn {
            padding: 10px 20px;
            border: 1px solid #EAEAEA;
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
        
        /* ======================================== */
        /* PRODUCT GRID */
        /* ======================================== */
        .browse-container {
            max-width: 1400px;
            margin: 0 auto;
            padding: 40px 5%;
        }
        
        .browse-heading {
            font-family: 'Playfair Display', serif;
            font-size: 14px;
            color: #666;
            margin-bottom: 28px;
            font-weight: 400;
            letter-spacing: 0.5px;
        }
        .browse-heading span {
            color: #6B1F2A;
            font-weight: 600;
        }
        
        .saree-grid-pro {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(280px, 1fr));
            gap: 32px;
        }
        
        /* Premium Card — single hover overlay pattern */
        .saree-card-pro {
            background: #FFFFFF;
            overflow: hidden;
            transition: all 0.35s ease;
            position: relative;
        }
        .saree-card-pro:hover {
            box-shadow: var(--shadow-lg);
        }
        
        .saree-card-img {
            height: 360px;
            position: relative;
            overflow: hidden;
            background: var(--cream-dark);
        }
        .saree-card-img img {
            width: 100%;
            height: 100%;
            object-fit: cover;
            transition: transform 0.6s ease;
            display: block;
        }
        .saree-card-pro:hover .saree-card-img img {
            transform: scale(1.06);
        }
        
        /* Badge */
        .saree-badge-pro {
            position: absolute;
            top: 16px;
            left: 16px;
            padding: 4px 12px;
            font-size: 10px;
            font-weight: 600;
            letter-spacing: 1px;
            text-transform: uppercase;
            z-index: 3;
        }
        .badge-premium { background: var(--charcoal); color: var(--gold); }
        .badge-popular { background: var(--maroon); color: #FFFFFF; }
        .badge-new { background: var(--gold); color: var(--charcoal); }

        /* Wishlist — alone, corner, never competes with overlay */
        .wish-corner-btn {
            position: absolute;
            top: 14px;
            right: 14px;
            width: 34px;
            height: 34px;
            border-radius: 50%;
            background: rgba(255,255,255,0.92);
            border: none;
            cursor: pointer;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 14px;
            z-index: 4;
            transition: all 0.2s ease;
        }
        .wish-corner-btn:hover { background: #fff; transform: scale(1.08); }
        .wish-corner-btn.wishlisted { color: #C53030; }

        /* Single centered overlay — one action, no competing zones */
        .card-overlay {
            position: absolute;
            inset: 0;
            background: rgba(43,18,22,0.0);
            display: flex;
            align-items: center;
            justify-content: center;
            opacity: 0;
            transition: all 0.3s ease;
            z-index: 2;
        }
        .saree-card-pro:hover .card-overlay {
            opacity: 1;
            background: rgba(43,18,22,0.42);
        }
        .quick-view-btn {
            padding: 11px 28px;
            background: var(--cream);
            color: var(--maroon-dark);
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
        .quick-view-btn:hover { background: #fff; }
        
        /* Card Body */
        .saree-card-body {
            padding: 18px 4px;
        }
        .saree-card-name {
            font-family: 'Playfair Display', serif;
            font-size: 16px;
            font-weight: 600;
            color: var(--charcoal);
            margin-bottom: 4px;
        }
        .saree-card-sub {
            font-size: 11px;
            color: var(--light-text);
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
            color: var(--maroon);
        }
        .price-sm {
            font-size: 11px;
            color: var(--light-text);
        }
        .deposit-badge {
            font-size: 10px;
            color: var(--light-text);
            background: var(--cream-dark);
            padding: 2px 8px;
            border-radius: 20px;
            margin-left: auto;
        }
        .sku-code {
            font-size: 10px;
            color: #BBB;
            letter-spacing: 1px;
            margin-bottom: 6px;
            text-transform: uppercase;
        }
        
        /* Single button — no second competing row */
        .btn-book {
            display: block;
            width: 100%;
            text-align: center;
            padding: 11px;
            background: var(--maroon);
            border-radius: 30px;
            color: #FFFFFF;
            font-weight: 500;
            font-size: 11px;
            letter-spacing: 0.5px;
            transition: all 0.25s ease;
            border: none;
            cursor: pointer;
            text-decoration: none;
            font-weight: 500;
            font-size: 11px;
            transition: all 0.25s ease;
            border: none;
            cursor: pointer;
            text-decoration: none;
            display: inline-block;
        }
        .btn-book:hover {
            background: #4A1520;
            transform: translateY(-1px);
        }
        
        /* Empty State */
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
        
        /* Responsive */
        @media (max-width: 900px) {
            .saree-grid-pro {
                gap: 20px;
            }
        }
        
        @media (max-width: 768px) {
            .filter-bar-pro {
                gap: 10px;
                position: static;
                box-shadow: none;
            }
            .results-count {
                margin-left: 0;
                order: 1;
            }
            .saree-grid-pro {
                grid-template-columns: repeat(2, 1fr);
                gap: 16px;
            }
            .saree-card-img {
                height: 240px;
            }
        }
        
        @media (max-width: 500px) {
            .saree-grid-pro {
                grid-template-columns: 1fr;
            }
            .filter-pill {
                font-size: 11px;
                padding: 8px 12px;
            }
        }
    </style>
</head>
<body class="browse-page">

<?php include 'includes/navbar.php'; ?>

<!-- Filter Bar -->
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
            <a href="/vastra/browse.php" class="filter-clear-btn">Clear All</a>
        <?php endif; ?>
    </form>

    <div class="results-count">
        <?= count($sarees) ?> item<?= count($sarees) != 1 ? 's' : '' ?>
    </div>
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
        'url'   => '/vastra/browse.php' . ($qsNoSearch ? '?' . http_build_query($qsNoSearch) : ''),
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
            <p style="font-size: 12px; margin-top: 4px;">Try adjusting your filters</p>
            <a href="/vastra/browse.php" class="btn-view" style="display: inline-block; margin-top: 20px; padding: 10px 24px;">View All Sarees</a>
        </div>
    <?php else: ?>
        <div class="saree-grid-pro">
            <?php foreach ($sarees as $i => $saree):
                $img = $saree['image'];
                $src = str_starts_with($img, 'http') ? $img : '/vastra/uploads/sarees/' . $img;
                $sc = $svgPalette[$saree['id'] % count($svgPalette)];
                $isWished = in_array($saree['id'], $wishlisted);
                $skuCode = 'VS' . str_pad($saree['id'], 4, '0', STR_PAD_LEFT);
                $svgFallback = "this.style.display='none';this.insertAdjacentHTML('afterend','<svg viewBox=\'0 0 280 300\' xmlns=\'http://www.w3.org/2000/svg\' style=\'width:100%;height:100%;display:block;position:absolute;inset:0\'><rect width=\'280\' height=\'300\' fill=\'{$sc[0]}\'/><polygon points=\'140,65 210,130 140,200 70,130\' fill=\'{$sc[2]}\'/><polygon points=\'140,85 195,130 140,180 85,130\' fill=\'{$sc[1]}\' opacity=\'0.5\'/><circle cx=\'140\' cy=\'130\' r=\'8\' fill=\'{$sc[1]}\'/><rect x=\'18\' y=\'258\' width=\'244\' height=\'32\' fill=\'{$sc[2]}\' opacity=\'0.85\'/></svg>')";
            ?>
            <div class="saree-card-pro">
                <div class="saree-card-img">
                    <img src="<?= htmlspecialchars($src) ?>" 
                         alt="<?= htmlspecialchars($saree['name']) ?>" 
                         onerror="<?= htmlspecialchars($svgFallback) ?>">
                    
                    <?php if ($saree['badge']): ?>
                        <span class="saree-badge-pro badge-<?= strtolower($saree['badge']) ?>">
                            <?= htmlspecialchars($saree['badge']) ?>
                        </span>
                    <?php endif; ?>

                    <button class="wish-corner-btn <?= $isWished ? 'wishlisted' : '' ?>"
                            onclick="toggleWishlistCard(<?= $saree['id'] ?>, this)"
                            title="<?= $isWished ? 'Remove from wishlist' : 'Add to wishlist' ?>">
                        <?= $isWished ? '❤️' : '🤍' ?>
                    </button>

                    <div class="card-overlay">
                        <a href="/vastra/product.php?id=<?= $saree['id'] ?>" class="quick-view-btn">Quick View</a>
                    </div>
                </div>
                
                <div class="saree-card-body">
                    <div class="sku-code"><?= $skuCode ?></div>
                    <div class="saree-card-name"><?= htmlspecialchars($saree['name']) ?></div>
                    <div class="saree-card-sub">
                        <?= htmlspecialchars($saree['occasion']) ?> • 
                        <?= htmlspecialchars($saree['fabric']) ?>
                    </div>
                    <div class="saree-card-price">
                        <span class="price-big">₹<?= number_format($saree['price_per_day']) ?></span>
                        <span class="price-sm">/ day</span>
                        <span class="deposit-badge">+₹<?= number_format($saree['deposit_amount']) ?></span>
                    </div>
                    <a href="/vastra/product.php?id=<?= $saree['id'] ?>" class="btn-book">Rent Now →</a>
                </div>
            </div>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>
</div>

<?php if ($totalPages > 1): ?>
<div style="display:flex; justify-content:center; gap:8px; margin:32px 0 50px; flex-wrap:wrap;">
    <?php for ($p = 1; $p <= $totalPages; $p++):
        $qs = $_GET; $qs['page'] = $p;
    ?>
        <a href="?<?= htmlspecialchars(http_build_query($qs)) ?>"
           style="padding:8px 14px; border:1px solid #EAEAEA; border-radius:30px; font-size:12px; text-decoration:none; color:<?= $p==$page?'#fff':'#333' ?>; background:<?= $p==$page?'#6B1F2A':'transparent' ?>;">
            <?= $p ?>
        </a>
    <?php endfor; ?>
</div>
<?php endif; ?>

<?php include 'includes/footer.php'; ?>
<div id="toast"></div>
<script src="/vastra/js/main.js"></script>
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
        // Open first at the default (left) position, then measure and flip
        // to right-aligned only if it actually overflows the viewport edge.
        // This works for any pill in any wrapped row, at any screen width.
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
    fetch('/vastra/ajax/toggle-wishlist.php', {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify({ saree_id: sareeId })
    })
    .then(r => r.json())
    .then(data => {
        if (data.success) {
            if (data.wishlisted) {
                btn.innerHTML = '❤️';
                btn.classList.add('wishlisted');
                btn.title = 'Remove from wishlist';
            } else {
                btn.innerHTML = '🤍';
                btn.classList.remove('wishlisted');
                btn.title = 'Add to wishlist';
            }
            if (typeof showToast === 'function') showToast(data.message);
        }
    });
}
</script>
</body>
</html>