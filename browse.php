<?php
require_once 'config/db.php';
require_once 'includes/auth.php';
requireLogin();

$occasion = $_GET['occasion'] ?? '';
$fabric   = $_GET['fabric']   ?? '';
$color    = $_GET['color']    ?? '';
$sort     = $_GET['sort']     ?? 'newest';
$search   = $_GET['search']   ?? '';

$where  = ["available = 1"];
$params = [];

if ($search) {
    $where[]  = "(name LIKE ? OR occasion LIKE ? OR fabric LIKE ?)";
    $params[] = "%$search%";
    $params[] = "%$search%";
    $params[] = "%$search%";
}
if ($occasion) { $where[] = "occasion = ?"; $params[] = $occasion; }
if ($fabric)   { $where[] = "fabric = ?";   $params[] = $fabric; }
if ($color)    { $where[] = "color = ?";    $params[] = $color; }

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
            z-index: 100;
        }
        
        .search-box {
            display: flex;
            align-items: center;
            border: 1px solid #EAEAEA;
            border-radius: 40px;
            overflow: hidden;
            background: #FFFFFF;
            flex: 1;
            min-width: 200px;
            max-width: 320px;
            transition: border-color 0.3s ease;
        }
        .search-box:hover {
            border-color: #C9A84C;
        }
        .search-box input {
            border: none;
            background: none;
            padding: 10px 16px;
            font-size: 13px;
            color: #333;
            outline: none;
            flex: 1;
            font-family: 'DM Sans', sans-serif;
        }
        .search-box input::placeholder {
            color: #AAA;
        }
        .search-box button {
            background: transparent;
            border: none;
            padding: 10px 16px;
            cursor: pointer;
            color: #666;
            font-size: 14px;
            transition: color 0.3s ease;
        }
        .search-box button:hover {
            color: #C9A84C;
        }
        
        .filter-sel {
            padding: 10px 28px 10px 16px;
            border: 1px solid #EAEAEA;
            border-radius: 40px;
            background: #FFFFFF;
            font-family: 'DM Sans', sans-serif;
            font-size: 12px;
            color: #333;
            cursor: pointer;
            outline: none;
            transition: all 0.3s ease;
            appearance: none;
            background-image: url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' width='12' height='12' viewBox='0 0 24 24' fill='none' stroke='%23999' stroke-width='2'%3E%3Cpath d='M6 9l6 6 6-6'/%3E%3C/svg%3E");
            background-repeat: no-repeat;
            background-position: right 14px center;
        }
        .filter-sel:hover {
            border-color: #C9A84C;
        }
        .filter-sel:focus {
            border-color: #C9A84C;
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
        
        /* Premium Card */
        .saree-card-pro {
            background: #FFFFFF;
            border-radius: 0;
            overflow: hidden;
            transition: all 0.4s ease;
            position: relative;
            border: 1px solid #F0F0F0;
        }
        .saree-card-pro:hover {
            transform: translateY(-6px);
            box-shadow: 0 20px 30px -12px rgba(0,0,0,0.08);
            border-color: #C9A84C;
        }
        
        .saree-card-img {
            height: 320px;
            position: relative;
            overflow: hidden;
            background: #F8F8F8;
        }
        .saree-card-img img {
            width: 100%;
            height: 100%;
            object-fit: cover;
            transition: transform 0.6s ease;
            display: block;
        }
        .saree-card-pro:hover .saree-card-img img {
            transform: scale(1.05);
        }
        
        /* Badge */
        .saree-badge-pro {
            position: absolute;
            top: 16px;
            left: 16px;
            padding: 4px 12px;
            border-radius: 20px;
            font-size: 10px;
            font-weight: 600;
            letter-spacing: 1px;
            text-transform: uppercase;
            z-index: 2;
        }
        .badge-premium { background: #1A1A1A; color: #C9A84C; }
        .badge-popular { background: #6B1F2A; color: #FFFFFF; }
        .badge-new { background: #C9A84C; color: #1A1A1A; }
        
        /* Hover Icons */
        .saree-card-icons {
            position: absolute;
            top: 16px;
            right: 16px;
            display: flex;
            flex-direction: column;
            gap: 8px;
            z-index: 4;
            opacity: 0;
            transform: translateX(10px);
            transition: all 0.25s ease;
        }
        .saree-card-pro:hover .saree-card-icons {
            opacity: 1;
            transform: translateX(0);
        }
        .saree-icon-btn {
            width: 36px;
            height: 36px;
            border-radius: 50%;
            background: #FFFFFF;
            border: none;
            cursor: pointer;
            display: flex;
            align-items: center;
            justify-content: center;
            box-shadow: 0 2px 8px rgba(0,0,0,0.1);
            transition: all 0.2s ease;
            text-decoration: none;
            color: #333;
            font-size: 14px;
        }
        .saree-icon-btn:hover {
            background: #6B1F2A;
            color: #FFFFFF;
        }
        .saree-icon-btn.wishlisted {
            background: #FFFFFF;
            color: #e53e3e;
        }
        .saree-icon-btn.wishlisted:hover {
            background: #e53e3e;
            color: #FFFFFF;
        }
        
        /* Card Body */
        .saree-card-body {
            padding: 20px;
        }
        .saree-card-name {
            font-family: 'Playfair Display', serif;
            font-size: 15px;
            font-weight: 600;
            color: #1A1A1A;
            margin-bottom: 4px;
        }
        .saree-card-sub {
            font-size: 11px;
            color: #888;
            margin-bottom: 12px;
            letter-spacing: 0.3px;
        }
        .saree-card-price {
            display: flex;
            align-items: baseline;
            gap: 8px;
            margin-bottom: 16px;
            flex-wrap: wrap;
        }
        .price-big {
            font-size: 18px;
            font-weight: 700;
            color: #6B1F2A;
        }
        .price-sm {
            font-size: 11px;
            color: #999;
        }
        .deposit-badge {
            font-size: 10px;
            color: #888;
            background: #F5F5F5;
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
        
        /* Buttons */
        .saree-card-btns {
            display: flex;
            gap: 10px;
        }
        .btn-view {
            flex: 1;
            text-align: center;
            padding: 10px;
            border: 1px solid #EAEAEA;
            border-radius: 30px;
            color: #333;
            font-weight: 500;
            font-size: 11px;
            transition: all 0.25s ease;
            background: transparent;
            text-decoration: none;
        }
        .btn-view:hover {
            border-color: #C9A84C;
            color: #C9A84C;
        }
        .btn-book {
            flex: 1;
            text-align: center;
            padding: 10px;
            background: #6B1F2A;
            border-radius: 30px;
            color: #FFFFFF;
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
            }
            .search-box {
                max-width: 100%;
                order: -1;
                width: 100%;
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
            .filter-sel {
                font-size: 11px;
                padding: 8px 24px 8px 12px;
            }
        }
    </style>
</head>
<body class="browse-page">

<?php include 'includes/navbar.php'; ?>

<!-- Filter Bar -->
<div class="filter-bar-pro">
    <form method="GET" style="display:contents;" id="filterForm">
        <div class="search-box">
            <input type="text" name="search"
                   placeholder="Search sarees..."
                   value="<?= htmlspecialchars($search) ?>">
            <button type="submit">🔍</button>
        </div>

        <select name="occasion" class="filter-sel" onchange="this.form.submit()">
            <option value="">All Occasions</option>
            <?php foreach ($occasions as $occ): ?>
                <option value="<?= $occ ?>" <?= $occasion === $occ ? 'selected' : '' ?>><?= $occ ?></option>
            <?php endforeach; ?>
        </select>

        <select name="fabric" class="filter-sel" onchange="this.form.submit()">
            <option value="">All Fabrics</option>
            <?php foreach ($fabrics as $fab): ?>
                <option value="<?= $fab ?>" <?= $fabric === $fab ? 'selected' : '' ?>><?= $fab ?></option>
            <?php endforeach; ?>
        </select>

        <select name="color" class="filter-sel" onchange="this.form.submit()">
            <option value="">All Colors</option>
            <?php foreach ($colors as $col): ?>
                <option value="<?= $col ?>" <?= $color === $col ? 'selected' : '' ?>><?= $col ?></option>
            <?php endforeach; ?>
        </select>

        <select name="sort" class="filter-sel" onchange="this.form.submit()">
            <option value="newest" <?= $sort==='newest' ?'selected':''?>>Newest First</option>
            <option value="price_low" <?= $sort==='price_low' ?'selected':''?>>Price: Low → High</option>
            <option value="price_high" <?= $sort==='price_high' ?'selected':''?>>Price: High → Low</option>
            <option value="popular" <?= $sort==='popular' ?'selected':''?>>Most Popular</option>
        </select>

        <?php if ($occasion || $fabric || $color || $search): ?>
            <a href="/vastra/browse.php" class="filter-clear-btn">Clear All</a>
        <?php endif; ?>
    </form>

    <div class="results-count">
        <?= count($sarees) ?> item<?= count($sarees) != 1 ? 's' : '' ?>
    </div>
</div>

<!-- Browse Grid -->
<div class="browse-container">

    <?php if ($occasion || $fabric || $color || $search): ?>
        <div class="browse-heading">
            Showing results
            <?php if ($occasion): ?> for <span><?= htmlspecialchars($occasion) ?></span><?php endif; ?>
            <?php if ($fabric): ?> · <span><?= htmlspecialchars($fabric) ?></span><?php endif; ?>
            <?php if ($search): ?> matching "<span><?= htmlspecialchars($search) ?></span>"<?php endif; ?>
        </div>
    <?php endif; ?>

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
                    
                    <div class="saree-card-icons">
                        <button class="saree-icon-btn <?= $isWished ? 'wishlisted' : '' ?>"
                                onclick="toggleWishlistCard(<?= $saree['id'] ?>, this)"
                                title="<?= $isWished ? 'Remove from wishlist' : 'Add to wishlist' ?>">
                            <?= $isWished ? '❤️' : '🤍' ?>
                        </button>
                        <a href="/vastra/product.php?id=<?= $saree['id'] ?>" class="saree-icon-btn" title="Quick View">🔍</a>
                        <a href="/vastra/availability.php?id=<?= $saree['id'] ?>" class="saree-icon-btn" title="Availability">🗓️</a>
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
                    <div class="saree-card-btns">
                        <a href="/vastra/product.php?id=<?= $saree['id'] ?>" class="btn-view">Details</a>
                        <a href="/vastra/product.php?id=<?= $saree['id'] ?>" class="btn-book">Rent →</a>
                    </div>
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