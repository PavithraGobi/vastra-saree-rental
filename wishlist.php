<?php
require_once 'config/db.php';
require_once 'includes/auth.php';
requireLogin();

$stmt = $pdo->prepare("
    SELECT w.*, s.name, s.image, s.price_per_day, s.deposit_amount,
           s.occasion, s.fabric, s.badge, s.available
    FROM wishlist w
    JOIN sarees s ON w.saree_id = s.id
    WHERE w.user_id = ?
    ORDER BY w.created_at DESC
");
$stmt->execute([$_SESSION['user_id']]);
$wishlist = $stmt->fetchAll();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>My Wishlist — VASTRA™</title>
    <link rel="icon" type="image/svg+xml" href="/vastra/assets/favicon.svg">
    <link href="https://fonts.googleapis.com/css2?family=Playfair+Display:wght@400;500;600;700&family=DM+Sans:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="/vastra/css/style.css">
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }
        
        .page-banner {
            background: linear-gradient(135deg, #1a0a0e, var(--dark-brown));
            padding: 48px 5%;
            text-align: center;
        }
        .page-banner h1 {
            font-family: 'Playfair Display', serif;
            font-size: 32px;
            font-weight: 500;
            color: #fff;
            margin-bottom: 8px;
        }
        .page-banner p {
            color: rgba(255,255,255,0.6);
            font-size: 14px;
        }
        
        .wishlist-wrap {
            max-width: 1100px;
            margin: 0 auto;
            padding: 48px 5%;
        }
        
        .wishlist-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(260px, 1fr));
            gap: 24px;
            margin-top: 24px;
        }
        
        .wish-card {
            background: #fff;
            border-radius: 16px;
            overflow: hidden;
            border: 1px solid var(--border);
            transition: all 0.2s;
            position: relative;
        }
        .wish-card:hover {
            transform: translateY(-4px);
            border-color: var(--gold);
        }
        
        .wish-img {
            height: 260px;
            overflow: hidden;
            position: relative;
            background: var(--cream-dark);
        }
        .wish-img img {
            width: 100%;
            height: 100%;
            object-fit: cover;
        }
        
        .wish-remove {
            position: absolute;
            top: 10px;
            right: 10px;
            width: 32px;
            height: 32px;
            border-radius: 50%;
            background: rgba(255,255,255,0.9);
            border: none;
            cursor: pointer;
            font-size: 14px;
            display: flex;
            align-items: center;
            justify-content: center;
            transition: all 0.2s;
        }
        .wish-remove:hover {
            background: #FFEBEE;
            transform: scale(1.05);
        }
        
        .unavailable-badge {
            position: absolute;
            bottom: 0;
            left: 0;
            right: 0;
            background: rgba(0,0,0,0.7);
            color: #fff;
            text-align: center;
            padding: 6px;
            font-size: 11px;
        }
        
        .wish-body {
            padding: 16px;
        }
        .wish-name {
            font-family: 'Playfair Display', serif;
            font-size: 15px;
            font-weight: 600;
            color: var(--charcoal);
            margin-bottom: 4px;
        }
        .wish-sub {
            font-size: 11px;
            color: #888;
            margin-bottom: 10px;
        }
        .wish-price {
            font-size: 16px;
            font-weight: 700;
            color: var(--maroon);
            margin-bottom: 12px;
        }
        .wish-price span {
            font-size: 11px;
            font-weight: 400;
            color: #888;
        }
        .wish-btns {
            display: flex;
            gap: 10px;
        }
        .btn-outline {
            flex: 1;
            text-align: center;
            padding: 8px;
            border: 1px solid #DDD;
            border-radius: 30px;
            font-size: 11px;
            font-weight: 500;
            text-decoration: none;
            color: #666;
            background: #fff;
        }
        .btn-outline:hover {
            border-color: var(--gold);
            color: var(--maroon);
        }
        .btn-primary {
            flex: 1;
            text-align: center;
            padding: 8px;
            background: var(--maroon);
            border-radius: 30px;
            font-size: 11px;
            font-weight: 500;
            text-decoration: none;
            color: #fff;
        }
        .btn-primary:hover {
            background: var(--maroon-dark);
        }
        .btn-primary.disabled {
            opacity: 0.5;
            cursor: not-allowed;
        }
        
        .empty-state {
            text-align: center;
            padding: 60px;
            background: #fff;
            border: 1px solid var(--border);
            border-radius: 20px;
        }
        .empty-icon {
            font-size: 48px;
            margin-bottom: 16px;
        }
        .empty-state p {
            color: #888;
        }
        
        @media (max-width: 600px) {
            .wishlist-grid {
                grid-template-columns: 1fr;
                gap: 16px;
            }
        }
    </style>
</head>
<body>

<?php include 'includes/navbar.php'; ?>

<div class="page-banner">
    <h1>My Wishlist</h1>
    <p>Sarees you love — saved for later</p>
</div>

<div class="wishlist-wrap">

    <?php if (empty($wishlist)): ?>
        <div class="empty-state">
            <div class="empty-icon">💗</div>
            <p>Your wishlist is empty</p>
            <a href="/vastra/browse.php" class="btn-primary" style="display: inline-block; margin-top: 16px; padding: 10px 24px;">Browse Sarees →</a>
        </div>
    <?php else: ?>
        <div style="font-size: 13px; color: #888;"><?= count($wishlist) ?> item(s) saved</div>
        <div class="wishlist-grid">
            <?php foreach ($wishlist as $item):
                $img = $item['image'];
                $src = str_starts_with($img, 'http') ? $img : '/vastra/uploads/sarees/' . $img;
            ?>
                <div class="wish-card" id="wish-<?= $item['saree_id'] ?>">
                    <div class="wish-img">
                        <img src="<?= htmlspecialchars($src) ?>" alt="<?= htmlspecialchars($item['name']) ?>">
                        <?php if (!$item['available']): ?>
                            <div class="unavailable-badge">Unavailable</div>
                        <?php endif; ?>
                    </div>
                    <button class="wish-remove" onclick="removeWishlist(<?= $item['saree_id'] ?>)" title="Remove">✕</button>
                    <div class="wish-body">
                        <div class="wish-name"><?= htmlspecialchars($item['name']) ?></div>
                        <div class="wish-sub"><?= htmlspecialchars($item['occasion']) ?> • <?= htmlspecialchars($item['fabric']) ?></div>
                        <div class="wish-price">₹<?= number_format($item['price_per_day']) ?><span>/day</span></div>
                        <div class="wish-btns">
                            <a href="/vastra/product.php?id=<?= $item['saree_id'] ?>" class="btn-outline">View</a>
                            <?php if ($item['available']): ?>
                                <a href="/vastra/product.php?id=<?= $item['saree_id'] ?>" class="btn-primary">Rent</a>
                            <?php else: ?>
                                <span class="btn-primary disabled" style="opacity:0.5;">Unavailable</span>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>
</div>

<?php include 'includes/footer.php'; ?>
<div id="toast"></div>
<script src="/vastra/js/main.js"></script>
<script>
function removeWishlist(sareeId) {
    fetch('/vastra/ajax/toggle-wishlist.php', {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify({ saree_id: sareeId })
    })
    .then(r => r.json())
    .then(data => {
        if (data.success) {
            const card = document.getElementById('wish-' + sareeId);
            card.style.transition = 'opacity 0.2s';
            card.style.opacity = '0';
            setTimeout(() => {
                card.remove();
                showToast('Removed from wishlist');
                if (document.querySelectorAll('.wish-card').length === 0) {
                    location.reload();
                }
            }, 200);
        }
    });
}
</script>
</body>
</html>