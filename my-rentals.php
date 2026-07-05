<?php
require_once 'config/db.php';
require_once 'includes/auth.php';
requireLogin();

// Fix: Add rental_amount calculation in the query
$stmt = $pdo->prepare("
    SELECT r.*, 
           s.name, 
           s.image, 
           s.fabric, 
           s.occasion, 
           s.price_per_day,
           (s.price_per_day * r.total_days) AS rental_amount,
           rv.id AS review_id
    FROM rentals r
    JOIN sarees s ON r.saree_id = s.id
    LEFT JOIN reviews rv ON rv.rental_id = r.id AND rv.user_id = r.user_id
    WHERE r.user_id = ?
    ORDER BY r.created_at DESC
");
$stmt->execute([$_SESSION['user_id']]);
$rentals = $stmt->fetchAll();

$statusConfig = [
    'pending' => ['label' => 'Pending', 'color' => '#B45309', 'bg' => '#FFFBEB'],
    'confirmed' => ['label' => 'Confirmed', 'color' => '#166534', 'bg' => '#F0FDF4'],
    'approved' => ['label' => 'Approved', 'color' => '#166534', 'bg' => '#F0FDF4'],
    'active' => ['label' => 'Active', 'color' => '#1D4ED8', 'bg' => '#EFF6FF'],
    'return_requested' => ['label' => 'Return Requested', 'color' => '#C2410C', 'bg' => '#FFF7ED'],
    'completed' => ['label' => 'Completed', 'color' => '#166534', 'bg' => '#F0FDF4'],
    'cancelled' => ['label' => 'Cancelled', 'color' => '#DC2626', 'bg' => '#FEF2F2'],
];

function getOrderNumber($id) {
    return 'VTR-' . str_pad($id, 5, '0', STR_PAD_LEFT);
}

function formatDate($date) {
    return date('M d, Y', strtotime($date));
}

// Calculate stats properly
$total = count($rentals);
$active = 0;
$pending = 0;
$completed = 0;
$cancelled = 0;

foreach ($rentals as $r) {
    switch ($r['status']) {
        case 'active':
        case 'confirmed':
            $active++;
            break;
        case 'pending':
        case 'approved':
            $pending++;
            break;
        case 'completed':
            $completed++;
            break;
        case 'cancelled':
            $cancelled++;
            break;
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>My Rentals — VASTRA™</title>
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
            background: #F4F2EF;
            font-family: 'DM Sans', sans-serif;
            color: #1A1A1A;
        }

        .rentals-page {
            max-width: 1100px;
            margin: 0 auto;
            padding: 24px 24px 60px;
        }

        .breadcrumb {
            font-size: 13px;
            color: #8A7A6A;
            margin-bottom: 20px;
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

        .page-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 24px;
            flex-wrap: wrap;
            gap: 12px;
        }
        .page-header h1 {
            font-family: 'Playfair Display', serif;
            font-size: 26px;
            font-weight: 600;
            color: #1A1A1A;
        }
        .page-header .count {
            font-size: 14px;
            color: #8A7A6A;
        }
        .page-header .count strong {
            color: #1A1A1A;
        }

        .order {
            background: #fff;
            border-radius: 4px;
            margin-bottom: 16px;
            border: 1px solid #E8E2DA;
            overflow: hidden;
        }

        .order-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding: 12px 20px;
            background: #FAF8F5;
            border-bottom: 1px solid #E8E2DA;
            flex-wrap: wrap;
            gap: 8px;
        }
        .order-header .left {
            display: flex;
            align-items: center;
            gap: 16px;
            flex-wrap: wrap;
        }
        .order-header .id {
            font-weight: 600;
            font-size: 14px;
            color: #1A1A1A;
        }
        .order-header .date {
            font-size: 12px;
            color: #8A7A6A;
        }
        .order-header .status {
            font-size: 12px;
            font-weight: 600;
            padding: 2px 12px;
            border-radius: 3px;
        }
        .order-header .payment {
            font-size: 12px;
            color: #8A7A6A;
        }
        .order-header .discount {
            color: #166534;
            font-weight: 600;
            margin-left: 6px;
        }

        .order-body {
            display: flex;
            padding: 16px 20px;
            gap: 20px;
        }

        .order-body .image {
            width: 80px;
            height: 100px;
            flex-shrink: 0;
            border-radius: 4px;
            overflow: hidden;
            background: #F0EBE4;
        }
        .order-body .image img {
            width: 100%;
            height: 100%;
            object-fit: cover;
        }

        .order-body .info {
            flex: 1;
            min-width: 0;
        }
        .order-body .name {
            font-family: 'Playfair Display', serif;
            font-size: 16px;
            font-weight: 600;
            color: #1A1A1A;
        }
        .order-body .meta {
            font-size: 13px;
            color: #6A5A4A;
            margin: 4px 0 8px;
        }
        .order-body .meta span {
            margin-right: 12px;
        }
        .order-body .meta .dot {
            color: #C9A84C;
        }

        .order-body .dates {
            display: flex;
            align-items: center;
            gap: 12px;
            font-size: 13px;
            flex-wrap: wrap;
        }
        .order-body .dates .lbl {
            font-size: 10px;
            text-transform: uppercase;
            color: #8A7A6A;
            font-weight: 600;
            letter-spacing: 0.3px;
        }
        .order-body .dates .val {
            font-weight: 500;
            color: #1A1A1A;
        }
        .order-body .dates .arrow {
            color: #C9A84C;
        }
        .order-body .days {
            background: #F0EBE4;
            padding: 1px 10px;
            border-radius: 3px;
            font-size: 11px;
            font-weight: 500;
            color: #5A4A3A;
        }

        .order-footer {
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding: 12px 20px;
            background: #FAF8F5;
            border-top: 1px solid #E8E2DA;
            flex-wrap: wrap;
            gap: 12px;
        }

        .order-footer .pricing {
            display: flex;
            gap: 20px;
            flex-wrap: wrap;
        }
        .order-footer .pricing .item {
            text-align: center;
        }
        .order-footer .pricing .item .lbl {
            font-size: 10px;
            text-transform: uppercase;
            color: #8A7A6A;
            font-weight: 600;
            letter-spacing: 0.3px;
        }
        .order-footer .pricing .item .amt {
            font-size: 14px;
            font-weight: 700;
            color: #1A1A1A;
        }
        .order-footer .pricing .item .amt.deposit {
            color: #2E7D32;
        }
        .order-footer .pricing .item .amt.total {
            color: #6B1F2A;
        }

        .order-footer .actions {
            display: flex;
            gap: 6px;
            flex-wrap: wrap;
        }

        .btn {
            padding: 5px 14px;
            border-radius: 3px;
            font-size: 12px;
            font-weight: 500;
            text-decoration: none;
            transition: all 0.2s;
            border: 1px solid #D8D0C8;
            background: #fff;
            color: #4A3A2A;
        }
        .btn:hover {
            border-color: #C9A84C;
            color: #6B1F2A;
        }
        .btn-primary {
            background: #3E1F1F;
            border-color: #3E1F1F;
            color: #C9A84C;
        }
        .btn-primary:hover {
            background: #2A1212;
            color: #C9A84C;
        }
        .btn-outline {
            border-color: #C9A84C;
            color: #6B1F2A;
        }
        .btn-outline:hover {
            background: #6B1F2A;
            border-color: #6B1F2A;
            color: #fff;
        }

        .empty {
            text-align: center;
            padding: 80px 20px;
            background: #fff;
            border-radius: 4px;
            border: 1px solid #E8E2DA;
        }
        .empty .icon {
            font-size: 48px;
            margin-bottom: 16px;
            display: block;
        }
        .empty h3 {
            font-family: 'Playfair Display', serif;
            font-size: 22px;
            color: #1A1A1A;
            margin-bottom: 4px;
        }
        .empty p {
            color: #8A7A6A;
            font-size: 15px;
            margin: 4px auto 20px;
            max-width: 400px;
            line-height: 1.6;
        }
        .btn-large {
            display: inline-block;
            padding: 10px 32px;
            background: #3E1F1F;
            color: #C9A84C;
            border-radius: 3px;
            text-decoration: none;
            font-weight: 600;
            font-size: 14px;
            transition: background 0.2s;
        }
        .btn-large:hover {
            background: #2A1212;
        }

        @media (max-width: 900px) {
            .rentals-page {
                padding: 20px 20px 48px;
            }
        }

        @media (max-width: 768px) {
            .rentals-page {
                padding: 16px 16px 40px;
            }
            
            .page-header {
                flex-direction: column;
                align-items: flex-start;
                gap: 6px;
            }
            .page-header h1 {
                font-size: 22px;
            }
            
            .order-body {
                flex-direction: column;
                align-items: center;
                text-align: center;
                padding: 16px;
            }
            .order-body .image {
                width: 100px;
                height: 120px;
            }
            .order-body .dates {
                justify-content: center;
            }
            
            .order-footer {
                flex-direction: column;
                align-items: stretch;
                text-align: center;
                padding: 12px 16px;
            }
            .order-footer .pricing {
                justify-content: center;
            }
            .order-footer .actions {
                justify-content: center;
            }
            
            .order-header {
                flex-direction: column;
                align-items: flex-start;
                padding: 10px 16px;
            }
            .order-header .left {
                width: 100%;
                justify-content: space-between;
            }
        }

        @media (max-width: 480px) {
            .rentals-page {
                padding: 12px 12px 32px;
            }
            
            .breadcrumb {
                font-size: 12px;
                margin-bottom: 14px;
            }
            
            .page-header h1 {
                font-size: 20px;
            }
            .page-header .count {
                font-size: 13px;
            }
            
            .order-header {
                padding: 8px 12px;
            }
            .order-header .id {
                font-size: 13px;
            }
            .order-header .date {
                font-size: 11px;
            }
            
            .order-body {
                padding: 12px;
                gap: 12px;
            }
            .order-body .image {
                width: 80px;
                height: 100px;
            }
            .order-body .name {
                font-size: 15px;
            }
            .order-body .meta {
                font-size: 12px;
            }
            .order-body .meta span {
                margin-right: 8px;
            }
            .order-body .dates {
                font-size: 12px;
                gap: 8px;
            }
            .order-body .days {
                font-size: 10px;
                padding: 1px 8px;
            }
            
            .order-footer {
                padding: 10px 12px;
                gap: 10px;
            }
            .order-footer .pricing {
                gap: 12px;
                width: 100%;
                justify-content: space-around;
            }
            .order-footer .pricing .item .amt {
                font-size: 13px;
            }
            
            .order-footer .actions {
                width: 100%;
                flex-direction: column;
            }
            .btn {
                width: 100%;
                justify-content: center;
                padding: 8px 14px;
                font-size: 12px;
            }
            
            .order-header .payment {
                font-size: 11px;
            }
            
            .empty {
                padding: 50px 16px;
            }
            .empty .icon {
                font-size: 40px;
            }
            .empty h3 {
                font-size: 19px;
            }
            .empty p {
                font-size: 14px;
            }
            .btn-large {
                width: 100%;
                text-align: center;
                padding: 10px 16px;
            }
        }

        @media (max-width: 360px) {
            .order-header .left {
                flex-direction: column;
                align-items: flex-start;
                gap: 4px;
            }
            .order-footer .pricing {
                flex-direction: column;
                gap: 4px;
            }
        }

        @media print {
            .btn, .btn-large {
                display: none !important;
            }
            .order {
                break-inside: avoid;
                border: 1px solid #ddd;
            }
            .order-body .image {
                width: 60px;
                height: 80px;
            }
        }
    </style>
</head>
<body>

<?php include 'includes/navbar.php'; ?>

<div class="rentals-page">

    <div class="breadcrumb">
        <a href="<?= url("dashboard.php") ?>">Home</a>
        <span>›</span>
        <span>My Rentals</span>
    </div>

    <div class="page-header">
        <h1>My Rentals</h1>
        <span class="count"><strong><?= $total ?></strong> <?= $total === 1 ? 'order' : 'orders' ?></span>
    </div>

    <!-- Orders -->
    <?php if (empty($rentals)): ?>
        <div class="empty">
            <span class="icon">🥻</span>
            <h3>No orders yet</h3>
            <p>Browse our collection and book your first saree rental.</p>
            <a href="<?= url("browse.php") ?>" class="btn-large">Browse Collection</a>
        </div>
    <?php else: ?>
        <?php foreach ($rentals as $r): 
            // Ensure rental_amount is set with fallback calculation
            if (!isset($r['rental_amount']) || $r['rental_amount'] === null) {
                $r['rental_amount'] = $r['price_per_day'] * $r['total_days'];
            }
            
            $img = $r['image'] ?? '';
            $src = str_starts_with($img, 'http') ? $img : url('uploads/sarees/') . $img;
            $fallback = 'https://images.unsplash.com/photo-1610030469983-98e550d6193c?w=200&h=250&fit=crop';
            
            $status = $statusConfig[$r['status']] ?? ['label' => ucfirst($r['status']), 'color' => '#6B7280', 'bg' => '#F9FAFB'];
            $orderNo = getOrderNumber($r['id']);
        ?>
        <div class="order">

            <div class="order-header">
                <div class="left">
                    <span class="id">#<?= $orderNo ?></span>
                    <span class="date"><?= formatDate($r['created_at']) ?></span>
                    <span class="status" style="background:<?= $status['bg'] ?>; color:<?= $status['color'] ?>;">
                        <?= $status['label'] ?>
                    </span>
                </div>
                <span class="payment">
                    <?= ucfirst($r['payment_method']) ?>
                    <?php if (!empty($r['discount_amount']) && $r['discount_amount'] > 0): ?>
                        <span class="discount">-₹<?= number_format($r['discount_amount']) ?></span>
                    <?php endif; ?>
                </span>
            </div>

            <div class="order-body">
                <div class="image">
                    <img src="<?= htmlspecialchars($src, ENT_QUOTES, 'UTF-8') ?>"
                         alt="<?= htmlspecialchars($r['name'], ENT_QUOTES, 'UTF-8') ?>"
                         loading="lazy"
                         onerror="this.onerror=null;this.src='<?= $fallback ?>'">
                </div>
                <div class="info">
                    <div class="name"><?= htmlspecialchars($r['name']) ?></div>
                    <div class="meta">
                        <span><?= htmlspecialchars($r['occasion']) ?></span>
                        <span class="dot">•</span>
                        <span><?= htmlspecialchars($r['fabric']) ?></span>
                        <span class="dot">•</span>
                        <span>₹<?= number_format($r['price_per_day']) ?>/day</span>
                    </div>
                    <div class="dates">
                        <div>
                            <span class="lbl">From</span>
                            <span class="val"><?= formatDate($r['rental_from']) ?></span>
                        </div>
                        <span class="arrow">→</span>
                        <div>
                            <span class="lbl">To</span>
                            <span class="val"><?= formatDate($r['rental_to']) ?></span>
                        </div>
                        <span class="days"><?= $r['total_days'] ?>d</span>
                    </div>
                </div>
            </div>

            <div class="order-footer">
                <div class="pricing">
                    <div class="item">
                        <div class="lbl">Rental</div>
                        <div class="amt">₹<?= number_format($r['rental_amount'] ?? 0) ?></div>
                    </div>
                    <div class="item">
                        <div class="lbl">Deposit</div>
                        <div class="amt deposit">₹<?= number_format($r['deposit_amount'] ?? 0) ?></div>
                    </div>
                    <div class="item">
                        <div class="lbl">Total</div>
                        <div class="amt total">₹<?= number_format($r['total_amount'] ?? 0) ?></div>
                    </div>
                </div>

                <div class="actions">
                    <a href="<?= url('receipt.php?id=' . ($r['id'])) ?>" class="btn">Receipt</a>
                    <a href="<?= url('order-tracking.php?id=' . ($r['id'])) ?>" class="btn">Track</a>
                    <a href="<?= url('product.php?id=' . ($r['saree_id'])) ?>" class="btn btn-outline">View</a>
                    <?php if ($r['status'] === 'active' || $r['status'] === 'confirmed'): ?>
                        <a href="<?= url('return-request.php?id=' . ($r['id'])) ?>" class="btn btn-primary">Return</a>
                    <?php endif; ?>
                    <?php if ($r['status'] === 'completed'): ?>
                        <?php if (!empty($r['review_id'])): ?>
                            <span class="btn" style="background:#F0FDF4; color:#166534; cursor:default;">★ Reviewed</span>
                        <?php else: ?>
                            <button type="button" class="btn btn-primary" onclick="openReviewModal(<?= (int)$r['id'] ?>, <?= (int)$r['saree_id'] ?>)">Write a Review</button>
                        <?php endif; ?>
                    <?php endif; ?>
                </div>
            </div>

        </div>
        <?php endforeach; ?>
    <?php endif; ?>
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
            <button type="button" class="btn-submit" onclick="submitReview()">Submit Review</button>
        </div>
    </div>
</div>

<style>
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
.review-modal-actions { display: flex; gap: 10px; }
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
.btn-cancel { background: #F5F0EA; color: #4A3A2A; }
.btn-submit { background: #6B1F2A; color: #fff; }
.btn-submit:hover { background: #4A1520; }
</style>

<?php include 'includes/footer.php'; ?>
<div id="toast"></div>
<script>const SITE_URL = '<?= SITE_URL ?>';</script>
<script src="<?= url('js/main.js') ?>"></script>
<script>
let selectedRating = 0;
let currentRentalId = 0;
let currentSareeId = 0;

window.openReviewModal = function(rentalId, sareeId) {
    currentRentalId = rentalId;
    currentSareeId = sareeId;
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

window.submitReview = function() {
    if (!selectedRating) {
        if (typeof showToast === 'function') showToast('Please select a rating');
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
            saree_id: currentSareeId,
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
</script>
</body>
</html>